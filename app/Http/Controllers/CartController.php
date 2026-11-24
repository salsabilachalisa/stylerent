<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Voucher;
use App\Services\CartService;
use App\Services\RentalRules;
use App\Services\StockService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function index()
    {
        return view('cart.index', CartService::summary());
    }

    public function add(Request $request)
    {
        $data = $this->validateId($request, [
            'product_id' => 'required|integer',
            'size' => 'required|string|max:10',
            'start' => 'required|date_format:Y-m-d',
            'end' => 'required|date_format:Y-m-d',
        ], ['size' => 'Ukuran', 'start' => 'Tanggal mulai', 'end' => 'Tanggal selesai']);

        $product = Product::active()->with('sizes')->find($data['product_id']);
        if (!$product || !$product->sizes->firstWhere('size', $data['size'])) {
            return back()->with('error', 'Produk atau ukuran tidak ditemukan.');
        }
        if ($err = RentalRules::validate($data['start'], $data['end'])) {
            return back()->with('error', $err)->withInput();
        }
        $free = StockService::free($product, $data['size'], $data['start'], $data['end'], CartService::holdsFor($product->id, $data['size']));
        if ($free < 1) {
            return back()->with('error', 'Maaf, ukuran ' . $data['size'] . ' tidak tersedia pada tanggal tersebut.')->withInput();
        }

        CartService::add($product->id, $data['size'], $data['start'], $data['end']);

        return redirect()->route('cart.index')->with('success', $product->name . ' (ukuran ' . $data['size'] . ') masuk keranjang.');
    }

    public function remove(string $key)
    {
        CartService::remove($key);
        return back()->with('success', 'Item dihapus dari keranjang.');
    }

    public function applyVoucher(Request $request)
    {
        $code = strtoupper(trim((string) $request->input('code')));
        if ($code === '') {
            return back()->with('error', 'Masukkan kode voucher.');
        }
        $voucher = Voucher::where('code', $code)->first();
        if (!$voucher || !$voucher->isUsable()) {
            return back()->with('error', 'Kode voucher tidak valid atau sudah tidak berlaku.');
        }
        session(['voucher' => $voucher->code]);
        return back()->with('success', 'Voucher ' . $voucher->code . ' dipasang. ' . $voucher->description() . '.');
    }

    public function removeVoucher()
    {
        session()->forget('voucher');
        return back()->with('success', 'Voucher dihapus.');
    }
}
