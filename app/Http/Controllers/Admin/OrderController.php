<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\LateFee;
use App\Services\RentalRules;
use App\Support\Notify;
use App\Support\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        Order::expireOverdue();
        $status = (string) $request->query('status', 'all');
        $q = trim((string) $request->query('q', ''));

        $orders = Order::with('items')
            ->when($status !== 'all' && isset(Order::LABELS[$status]), fn ($query) => $query->where('status', $status))
            ->when($q !== '', fn ($query) => $query->where(function ($w) use ($q) {
                $w->where('code', 'like', '%' . $q . '%')->orWhere('customer_name', 'like', '%' . $q . '%')->orWhere('phone', 'like', '%' . $q . '%');
            }))
            ->latest()->paginate(15)->withQueryString();

        return view('admin.orders.index', ['orders' => $orders, 'status' => $status, 'q' => $q]);
    }

    public function show(Order $order)
    {
        Order::expireOverdue();
        $order->refresh()->load('items', 'user');
        $store = Store::info();
        return view('admin.orders.show', [
            'order' => $order,
            'next' => Order::NEXT[$order->status] ?? [],
            'store' => $store,
            'late' => self::lateFor($order, $store['late_fee_percent']),
            'waLink' => Notify::waLink($order, $store),
        ]);
    }

    public function updateStatus(Request $request, Order $order)
    {
        $new = (string) $request->input('status');
        $allowed = Order::NEXT[$order->status] ?? [];
        if (!in_array($new, $allowed, true)) {
            return back()->with('error', 'Perubahan status tidak diizinkan dari "' . $order->statusLabel() . '".');
        }

        $this->validateId($request, [
            'payment_note' => 'nullable|string|max:300',
            'admin_note' => 'nullable|string|max:500',
            'deposit_refund' => 'nullable|integer|min:0',
            'late_fee' => 'nullable|integer|min:0|max:100000000',
        ], ['payment_note' => 'Alasan penolakan', 'admin_note' => 'Catatan admin', 'deposit_refund' => 'Deposit dikembalikan', 'late_fee' => 'Denda keterlambatan']);

        $update = ['status' => $new];
        if ($request->filled('admin_note')) {
            $update['admin_note'] = $request->input('admin_note');
        }

        if ($new === 'dibayar') {
            $update['paid_at'] = now();
            $update['payment_note'] = null;
        }
        if ($new === 'menunggu_pembayaran') {
            // bukti ditolak: pelanggan diberi waktu unggah ulang
            $update['payment_note'] = $request->input('payment_note') ?: 'Bukti pembayaran belum sesuai. Mohon unggah ulang.';
            $update['expires_at'] = now()->addMinutes(Store::info()['payment_window']);
            $update['proof_path'] = null;
        }
        if ($new === 'dikirim') {
            $update['shipped_at'] = now();
        }
        if ($new === 'dikembalikan') {
            $update['returned_at'] = now();
            $update['late_fee'] = $request->filled('late_fee')
                ? (int) $request->input('late_fee')
                : self::lateFor($order, Store::info()['late_fee_percent'])['fee'];
        }
        if ($new === 'selesai') {
            $maxRefund = max(0, (int) $order->deposit_total - (int) $order->late_fee);
            $refund = $request->filled('deposit_refund') ? (int) $request->input('deposit_refund') : $maxRefund;
            $update['deposit_refund'] = min($refund, (int) $order->deposit_total);
        }

        $order->update($update);

        $mailed = false;
        if (in_array($new, ['dibayar', 'menunggu_pembayaran', 'dikirim', 'dikembalikan', 'selesai', 'dibatalkan'], true)) {
            $mailed = Notify::email($order->fresh(['user', 'items']), Store::info());
        }

        return back()->with('success', 'Status pesanan ' . $order->code . ' diubah menjadi "' . Order::LABELS[$new] . '".'
            . ($mailed ? ' Email notifikasi dikirim ke pelanggan.' : ''));
    }

    /** Perkiraan denda: tanggal kembali = hari ini (atau tanggal kembali yang sudah tercatat). */
    public static function lateFor(Order $order, int $percent): array
    {
        $returnDate = $order->returned_at ? $order->returned_at->timezone(RentalRules::TIMEZONE)->format('Y-m-d') : RentalRules::today();
        $items = $order->items->map(fn ($i) => ['price' => $i->price, 'end_date' => $i->end_date->format('Y-m-d')])->all();
        return LateFee::compute($items, $returnDate, $percent);
    }

    /** Invoice untuk admin (halaman pelanggan hanya bisa dibuka pemilik pesanan). */
    public function invoice(Order $order)
    {
        abort_unless($order->isPaid(), 404, 'Invoice tersedia setelah pembayaran diverifikasi.');
        return view('orders.invoice', [
            'order' => $order->load('items', 'user'),
            'store' => Store::info(),
            'backUrl' => route('admin.orders.show', $order),
        ]);
    }

    public function ktp(Order $order)
    {
        return $this->serve($order->ktp_path);
    }

    public function proof(Order $order)
    {
        return $this->serve($order->proof_path);
    }

    public function export()
    {
        $filename = 'pesanan-stylerent-' . date('Ymd') . '.csv';
        $safe = function ($v) {
            $v = (string) $v;
            // cegah injeksi rumus saat dibuka di Excel
            return preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v;
        };

        return response()->streamDownload(function () use ($safe) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Kode', 'Tanggal', 'Nama', 'HP', 'Alamat', 'Item', 'Metode', 'Subtotal', 'Deposit', 'Diskon', 'Denda', 'Total', 'Status']);
            Order::with('items')->orderBy('id')->chunk(200, function ($orders) use ($out, $safe) {
                foreach ($orders as $o) {
                    fputcsv($out, [
                        $o->code, $o->created_at->format('Y-m-d H:i'), $safe($o->customer_name), $safe($o->phone), $safe($o->address),
                        $safe($o->items->map(fn ($i) => $i->product_name . ' (' . $i->size . ') ' . $i->start_date->format('Y-m-d') . '..' . $i->end_date->format('Y-m-d'))->implode('; ')),
                        $o->methodLabel(), $o->subtotal, $o->deposit_total, $o->discount, $o->late_fee, $o->total, $o->statusLabel(),
                    ]);
                }
            });
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function serve(?string $path)
    {
        abort_unless($path && Storage::exists($path), 404, 'Berkas tidak ditemukan.');
        return response()->file(Storage::path($path));
    }
}
