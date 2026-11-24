@extends('layouts.admin')

@section('title', 'Voucher')

@section('content')
    <h1 class="text-2xl font-serif font-bold text-pine-900 mb-6">Voucher Diskon</h1>

    <div class="grid lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 card overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-mist-100 text-ink-700">
                    <tr><th scope="col" class="p-3">Kode</th><th scope="col" class="p-3">Aturan</th><th scope="col" class="p-3">Terpakai</th><th scope="col" class="p-3">Status</th><th scope="col" class="p-3"><span class="sr-only">Aksi</span></th></tr>
                </thead>
                <tbody class="divide-y divide-mist-200">
                    @forelse($vouchers as $v)
                        <tr class="align-top">
                            <td class="p-3 font-mono font-bold text-ink-900">{{ $v->code }}</td>
                            <td class="p-3 text-ink-700">{{ $v->description() }}{{ $v->expires_at ? ' · s.d. ' . \App\Support\Fmt::date($v->expires_at) : '' }}</td>
                            <td class="p-3 text-ink-700">{{ $v->used_count }}{{ $v->quota !== null ? ' / ' . $v->quota : '' }}</td>
                            <td class="p-3">
                                @if($v->isUsable())<span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-300 text-xs font-bold">Aktif</span>
                                @else<span class="px-2.5 py-1 rounded-full bg-mist-100 text-ink-500 border border-mist-300 text-xs font-bold">Tidak aktif</span>@endif
                            </td>
                            <td class="p-3 whitespace-nowrap text-right">
                                <form method="POST" action="{{ route('admin.vouchers.toggle', $v) }}" class="inline">@csrf<button type="submit" class="px-3 py-1.5 btn-soft text-xs">{{ $v->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
                                <form method="POST" action="{{ route('admin.vouchers.destroy', $v) }}" class="inline" onsubmit="return confirm('Hapus voucher ini?');">@csrf @method('DELETE')<button type="submit" class="px-3 py-1.5 text-xs rounded-xl border border-rose-300 text-rose-700 hover:bg-rose-50 font-semibold">Hapus</button></form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="p-8 text-center text-ink-500">Belum ada voucher.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <form method="POST" action="{{ route('admin.vouchers.store') }}" class="card p-5 space-y-3 self-start" novalidate>
            @csrf
            <h2 class="font-serif font-bold text-lg text-pine-900">Buat Voucher</h2>
            <div>
                <label for="code" class="label">Kode *</label>
                <input type="text" id="code" name="code" value="{{ old('code') }}" class="field uppercase @error('code') field-error @enderror" maxlength="40" required>
                @error('code')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="type" class="label">Jenis *</label>
                    <select id="type" name="type" class="field">
                        <option value="percent" {{ old('type') === 'percent' ? 'selected' : '' }}>Persen (%)</option>
                        <option value="flat" {{ old('type') === 'flat' ? 'selected' : '' }}>Nominal (Rp)</option>
                    </select>
                </div>
                <div>
                    <label for="value" class="label">Nilai *</label>
                    <input type="number" id="value" name="value" min="1" value="{{ old('value') }}" class="field @error('value') field-error @enderror" required>
                    @error('value')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                </div>
            </div>
            <div>
                <label for="max_discount" class="label">Maks. diskon (Rp, untuk persen)</label>
                <input type="number" id="max_discount" name="max_discount" min="0" value="{{ old('max_discount') }}" class="field">
            </div>
            <div>
                <label for="min_subtotal" class="label">Minimal subtotal sewa (Rp)</label>
                <input type="number" id="min_subtotal" name="min_subtotal" min="0" value="{{ old('min_subtotal', 0) }}" class="field">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="quota" class="label">Kuota</label>
                    <input type="number" id="quota" name="quota" min="1" value="{{ old('quota') }}" class="field" placeholder="tanpa batas">
                </div>
                <div>
                    <label for="expires_at" class="label">Berakhir</label>
                    <input type="date" id="expires_at" name="expires_at" value="{{ old('expires_at') }}" class="field">
                </div>
            </div>
            <button type="submit" class="w-full py-3 btn-gold text-sm">Simpan Voucher</button>
        </form>
    </div>
@endsection
