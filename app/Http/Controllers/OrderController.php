<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Review;
use App\Support\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OrderController extends Controller
{
    private function own(Order $order): Order
    {
        abort_unless($order->user_id === Auth::id(), 404);
        return $order;
    }

    public function index()
    {
        Order::expireOverdue();
        $orders = Order::where('user_id', Auth::id())->with('items')->latest()->paginate(10);
        return view('orders.index', ['orders' => $orders]);
    }

    public function show(Order $order)
    {
        $this->own($order);
        Order::expireOverdue();
        $order->refresh()->load('items');

        $reviewed = Review::where('user_id', Auth::id())->where('order_id', $order->id)->pluck('product_id')->all();

        return view('orders.show', [
            'order' => $order,
            'store' => Store::info(),
            'reviewed' => $reviewed,
        ]);
    }

    public function invoice(Order $order)
    {
        $this->own($order);
        abort_unless($order->isPaid(), 404);
        return view('orders.invoice', ['order' => $order->load('items', 'user'), 'store' => Store::info()]);
    }

    public function uploadProof(Request $request, Order $order)
    {
        $this->own($order);
        Order::expireOverdue();
        $order->refresh();

        if ($order->status !== 'menunggu_pembayaran') {
            return back()->with('error', 'Bukti pembayaran tidak dapat diunggah pada status pesanan ini.');
        }

        $this->validateId($request, [
            'proof' => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:3072',
            'sender_name' => 'nullable|string|max:100',
        ], ['proof' => 'Bukti pembayaran', 'sender_name' => 'Nama pengirim']);

        $order->update([
            'proof_path' => $request->file('proof')->store('proofs'),
            'sender_name' => $request->input('sender_name'),
            'proof_uploaded_at' => now(),
            'status' => 'menunggu_verifikasi',
            'payment_note' => null,
        ]);

        return back()->with('success', 'Bukti pembayaran terkirim. Admin akan memverifikasi pesanan Anda.');
    }

    public function cancel(Order $order)
    {
        $this->own($order);
        if (!in_array($order->status, ['menunggu_pembayaran', 'menunggu_verifikasi'], true)) {
            return back()->with('error', 'Pesanan ini tidak dapat dibatalkan lagi. Hubungi toko untuk bantuan.');
        }
        $order->update(['status' => 'dibatalkan']);
        return back()->with('success', 'Pesanan dibatalkan.');
    }

    public function review(Request $request, Order $order)
    {
        $this->own($order);
        if ($order->status !== 'selesai') {
            return back()->with('error', 'Ulasan hanya bisa diberikan setelah pesanan selesai.');
        }
        $data = $this->validateId($request, [
            'product_id' => 'required|integer',
            'rating' => 'required|integer|between:1,5',
            'comment' => 'nullable|string|max:500',
        ], ['rating' => 'Rating', 'comment' => 'Ulasan']);

        $belongs = $order->items()->where('product_id', $data['product_id'])->exists();
        if (!$belongs) {
            return back()->with('error', 'Produk tidak ada dalam pesanan ini.');
        }

        Review::updateOrCreate(
            ['user_id' => Auth::id(), 'product_id' => $data['product_id'], 'order_id' => $order->id],
            ['rating' => $data['rating'], 'comment' => $data['comment'] ?? null]
        );

        return back()->with('success', 'Terima kasih! Ulasan Anda tersimpan.');
    }
}
