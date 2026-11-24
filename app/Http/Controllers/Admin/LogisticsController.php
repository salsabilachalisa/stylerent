<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\RentalRules;
use App\Support\Store;

/** Antrian kerja harian: apa yang harus dikirim, sedang disewa, dan harus kembali. */
class LogisticsController extends Controller
{
    public function index()
    {
        Order::expireOverdue();
        $store = Store::info();
        $today = RentalRules::today();

        $ship = Order::with('items')->where('status', 'dibayar')->get()
            ->sortBy(fn ($o) => $o->items->min('start_date'))->values();

        $active = Order::with('items')->whereIn('status', ['dikirim', 'disewa'])->get()
            ->map(function ($o) use ($today, $store) {
                $end = $o->items->max('end_date')->format('Y-m-d');
                $late = \App\Services\LateFee::compute(
                    $o->items->map(fn ($i) => ['price' => $i->price, 'end_date' => $i->end_date->format('Y-m-d')])->all(),
                    $today,
                    $store['late_fee_percent']
                );
                $o->due = $end;
                $o->late_days = $late['max_late_days'];
                $o->late_estimate = $late['fee'];
                return $o;
            })->sortBy('due')->values();

        $checking = Order::with('items')->where('status', 'dikembalikan')->orderBy('returned_at')->get();

        return view('admin.logistics', [
            'ship' => $ship,
            'active' => $active,
            'checking' => $checking,
            'store' => $store,
            'today' => $today,
        ]);
    }
}
