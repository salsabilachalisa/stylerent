<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Voucher;
use App\Services\CartService;
use App\Services\Pricing;
use App\Services\StockService;
use App\Support\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    public function show()
    {
        $summary = CartService::summary();
        if (!$summary['lines']) {
            return redirect()->route('cart.index')->with('error', 'Keranjang masih kosong.');
        }
        if ($summary['has_problem']) {
            return redirect()->route('cart.index')->with('error', 'Ada item yang bermasalah. Periksa keranjang Anda.');
        }
        return view('checkout.index', $summary + ['store' => Store::info(), 'user' => Auth::user()]);
    }

    public function store(Request $request)
    {
        $store = Store::info();
        $methods = $store['qris_image'] ? 'transfer,qris' : 'transfer';

        $data = $this->validateId($request, [
            'customer_name' => ['required', 'string', 'min:3', 'max:100', 'regex:/^[\p{L} .,\'-]+$/u'],
            'phone' => ['required', 'regex:/^(\+62|62|0)8[1-9][0-9]{7,11}$/'],
            'address' => 'required|string|min:15|max:500',
            'payment_method' => 'required|in:' . $methods,
            'ktp' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
            'agree' => 'accepted',
        ], [
            'customer_name' => 'Nama lengkap',
            'phone' => 'Nomor HP',
            'address' => 'Alamat pengiriman',
            'payment_method' => 'Metode pembayaran',
            'ktp' => 'Foto KTP/SIM',
            'agree' => 'Syarat & ketentuan',
        ]);
        $data['phone'] = preg_replace('/[\s\-().]/', '', $data['phone']);

        $summary = CartService::summary();
        if (!$summary['lines']) {
            return redirect()->route('cart.index')->with('error', 'Keranjang masih kosong.');
        }
        if ($summary['has_problem']) {
            return redirect()->route('cart.index')->with('error', 'Ada item yang tidak lagi tersedia. Periksa keranjang Anda.');
        }

        $ktpPath = $request->file('ktp')->store('ktp');   // disk 'local' (privat, tidak bisa diakses publik)

        try {
            $order = DB::transaction(function () use ($summary, $data, $ktpPath, $store) {
                // Kunci baris stok agar dua pembeli tidak mengambil unit terakhir bersamaan.
                $accepted = [];
                foreach ($summary['lines'] as $l) {
                    DB::table('product_sizes')->where('product_id', $l['product']->id)->where('size', $l['size'])->lockForUpdate()->get();
                }
                foreach ($summary['lines'] as $l) {
                    $k = $l['product']->id . '|' . $l['size'];
                    $free = StockService::free($l['product'], $l['size'], $l['start'], $l['end'], $accepted[$k] ?? []);
                    if ($free < 1) {
                        throw new \RuntimeException($l['product']->name . ' (ukuran ' . $l['size'] . ') baru saja tidak tersedia.');
                    }
                    $accepted[$k][] = ['start' => $l['start'], 'end' => $l['end']];
                }

                // Voucher dicek ulang di dalam transaksi.
                $voucher = null;
                if ($summary['voucher']) {
                    $voucher = Voucher::where('id', $summary['voucher']->id)->lockForUpdate()->first();
                    if (!$voucher || !$voucher->isUsable()) {
                        $voucher = null;
                    }
                }
                $pricing = Pricing::compute($summary['lines'], $voucher ? $voucher->toRule() : null);
                $voucherUsed = $voucher && $pricing['voucher_ok'];

                $order = Order::create([
                    'code' => 'SR' . date('ymd') . strtoupper(Str::random(4)),
                    'user_id' => Auth::id(),
                    'customer_name' => $data['customer_name'],
                    'phone' => $data['phone'],
                    'address' => $data['address'],
                    'status' => 'menunggu_pembayaran',
                    'payment_method' => $data['payment_method'],
                    'subtotal' => $pricing['subtotal'],
                    'deposit_total' => $pricing['deposit'],
                    'discount' => $pricing['discount'],
                    'total' => $pricing['total'],
                    'voucher_code' => $voucherUsed ? $voucher->code : null,
                    'ktp_path' => $ktpPath,
                    'expires_at' => now()->addMinutes($store['payment_window']),
                ]);

                foreach ($summary['lines'] as $l) {
                    $order->items()->create([
                        'product_id' => $l['product']->id,
                        'product_name' => $l['product']->name,
                        'size' => $l['size'],
                        'start_date' => $l['start'],
                        'end_date' => $l['end'],
                        'days' => $l['days'],
                        'price' => $l['price'],
                        'deposit' => $l['deposit'],
                        'image' => $l['product']->image,
                    ]);
                }

                if ($voucherUsed) {
                    $voucher->increment('used_count');
                }
                return $order;
            });
        } catch (\RuntimeException $e) {
            \Illuminate\Support\Facades\Storage::delete($ktpPath);
            return redirect()->route('cart.index')->with('error', $e->getMessage() . ' Periksa keranjang Anda.');
        }

        // Simpan data penyewa ke profil agar checkout berikutnya lebih cepat.
        Auth::user()->update(['phone' => $data['phone'], 'address' => $data['address']]);

        CartService::clear();

        return redirect()->route('orders.show', $order)
            ->with('success', 'Pesanan ' . $order->code . ' dibuat. Selesaikan pembayaran dan unggah bukti transfer.');
    }
}
