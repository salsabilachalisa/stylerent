<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\Store;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SettingController extends Controller
{
    public function edit()
    {
        return view('admin.settings', ['s' => Store::info()]);
    }

    public function update(Request $request)
    {
        $data = $this->validateId($request, [
            'store_name' => 'required|string|max:60',
            'tagline' => 'nullable|string|max:80',
            'address' => 'required|string|max:300',
            'phone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:100',
            'bank_name' => 'required|string|max:40',
            'bank_account_number' => ['required', 'string', 'max:40', 'regex:/^[0-9 \-]+$/'],
            'bank_account_name' => 'required|string|max:80',
            'payment_window_minutes' => 'required|integer|between:15,1440',
            'late_fee_percent' => 'required|integer|between:0,300',
            'qris_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072',
        ], [
            'store_name' => 'Nama toko', 'tagline' => 'Tagline', 'address' => 'Alamat', 'phone' => 'Telepon', 'email' => 'Email',
            'bank_name' => 'Nama bank', 'bank_account_number' => 'Nomor rekening', 'bank_account_name' => 'Nama pemilik rekening',
            'payment_window_minutes' => 'Batas waktu bayar (menit)', 'late_fee_percent' => 'Denda keterlambatan', 'qris_image' => 'Gambar QRIS',
        ]);

        foreach (['store_name', 'tagline', 'address', 'phone', 'email', 'bank_name', 'bank_account_number', 'bank_account_name', 'payment_window_minutes', 'late_fee_percent'] as $key) {
            Setting::put($key, $data[$key] ?? '');
        }

        if ($request->hasFile('qris_image')) {
            $file = $request->file('qris_image');
            $name = 'qris-' . Str::random(10) . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('uploads/settings'), $name);
            Setting::put('qris_image', 'uploads/settings/' . $name);
        } elseif ($request->boolean('remove_qris')) {
            Setting::put('qris_image', '');
        }

        return back()->with('success', 'Pengaturan toko disimpan.');
    }
}
