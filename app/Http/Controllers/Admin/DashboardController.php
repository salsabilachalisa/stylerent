<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        Order::expireOverdue();

        $monthOrders = Order::whereIn('status', Order::PAID)
            ->whereYear('paid_at', now()->year)->whereMonth('paid_at', now()->month);

        return view('admin.dashboard', [
            'stats' => [
                'verifikasi' => Order::where('status', 'menunggu_verifikasi')->count(),
                'menunggu' => Order::where('status', 'menunggu_pembayaran')->count(),
                'perlu_kirim' => Order::where('status', 'dibayar')->count(),
                'sedang_sewa' => Order::whereIn('status', ['dikirim', 'disewa'])->count(),
                'pendapatan_bulan' => (int) (clone $monthOrders)->sum('subtotal') - (int) (clone $monthOrders)->sum('discount') + (int) (clone $monthOrders)->sum('late_fee'),
                'deposit_ditahan' => (int) Order::whereIn('status', ['dibayar', 'dikirim', 'disewa', 'dikembalikan'])->sum('deposit_total'),
                'produk' => Product::count(),
                'pelanggan' => User::where('role', 'customer')->count(),
            ],
            'recent' => Order::with('items')->latest()->take(8)->get(),
            'perluTindakan' => Order::with('items')->whereIn('status', ['menunggu_verifikasi', 'dibayar', 'disewa', 'dikembalikan'])->orderBy('updated_at')->take(8)->get(),
        ]);
    }
}
