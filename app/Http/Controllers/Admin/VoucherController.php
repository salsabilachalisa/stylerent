<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Voucher;
use Illuminate\Http\Request;

class VoucherController extends Controller
{
    public function index()
    {
        return view('admin.vouchers', ['vouchers' => Voucher::orderByDesc('id')->get()]);
    }

    public function store(Request $request)
    {
        $data = $this->validateId($request, [
            'code' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9_-]+$/', 'unique:vouchers,code'],
            'type' => 'required|in:percent,flat',
            'value' => 'required|integer|min:1|max:100000000',
            'max_discount' => 'nullable|integer|min:0',
            'min_subtotal' => 'nullable|integer|min:0',
            'quota' => 'nullable|integer|min:1',
            'expires_at' => 'nullable|date',
        ], ['code' => 'Kode voucher', 'type' => 'Jenis', 'value' => 'Nilai', 'max_discount' => 'Maks. diskon', 'min_subtotal' => 'Minimal sewa', 'quota' => 'Kuota', 'expires_at' => 'Tanggal berakhir']);

        if ($data['type'] === 'percent' && $data['value'] > 100) {
            return back()->withInput()->withErrors(['value' => 'Persentase maksimal 100.']);
        }

        Voucher::create([
            'code' => strtoupper($data['code']),
            'type' => $data['type'],
            'value' => $data['value'],
            'max_discount' => $data['max_discount'] ?? null,
            'min_subtotal' => $data['min_subtotal'] ?? 0,
            'quota' => $data['quota'] ?? null,
            'expires_at' => $data['expires_at'] ?? null,
            'is_active' => true,
        ]);

        return back()->with('success', 'Voucher ' . strtoupper($data['code']) . ' dibuat.');
    }

    public function toggle(Voucher $voucher)
    {
        $voucher->update(['is_active' => !$voucher->is_active]);
        return back()->with('success', 'Voucher ' . $voucher->code . ($voucher->is_active ? ' diaktifkan.' : ' dinonaktifkan.'));
    }

    public function destroy(Voucher $voucher)
    {
        $voucher->delete();
        return back()->with('success', 'Voucher dihapus.');
    }
}
