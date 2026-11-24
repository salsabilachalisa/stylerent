<?php

namespace App\Support;

use App\Models\Setting;

/** Info toko (dari tabel settings) dengan nilai bawaan. */
class Store
{
    public static function info(): array
    {
        return [
            'name' => Setting::get('store_name', 'StyleRent'),
            'tagline' => Setting::get('tagline', 'Luxury Apparel & Footwear'),
            'address' => Setting::get('address', 'Palembang, Sumatera Selatan'),
            'phone' => Setting::get('phone', ''),
            'email' => Setting::get('email', ''),
            'bank_name' => Setting::get('bank_name', 'BCA'),
            'bank_account_number' => Setting::get('bank_account_number', ''),
            'bank_account_name' => Setting::get('bank_account_name', ''),
            'qris_image' => Setting::get('qris_image', ''),
            'late_fee_percent' => (int) Setting::get('late_fee_percent', 50),
            'payment_window' => (int) Setting::get('payment_window_minutes', 120),
        ];
    }
}
