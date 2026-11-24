@extends('layouts.admin')

@section('title', 'Pengaturan Toko')

@section('content')
    <h1 class="text-2xl font-serif font-bold text-pine-900 mb-6">Pengaturan Toko</h1>

    <form method="POST" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data" class="card p-6 space-y-6 max-w-3xl" novalidate>
        @csrf
        @method('PUT')

        <fieldset class="space-y-4">
            <legend class="font-serif font-bold text-lg text-ink-900 mb-1">Profil Usaha</legend>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label for="store_name" class="label">Nama toko *</label>
                    <input type="text" id="store_name" name="store_name" value="{{ old('store_name', $s['name']) }}" class="field @error('store_name') field-error @enderror" required>
                    @error('store_name')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="tagline" class="label">Tagline</label>
                    <input type="text" id="tagline" name="tagline" value="{{ old('tagline', $s['tagline']) }}" class="field">
                </div>
            </div>
            <div>
                <label for="address" class="label">Alamat *</label>
                <textarea id="address" name="address" rows="2" class="field @error('address') field-error @enderror" required>{{ old('address', $s['address']) }}</textarea>
                @error('address')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
            </div>
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label for="phone" class="label">Telepon / WhatsApp</label>
                    <input type="text" id="phone" name="phone" value="{{ old('phone', $s['phone']) }}" class="field">
                </div>
                <div>
                    <label for="email" class="label">Email</label>
                    <input type="email" id="email" name="email" value="{{ old('email', $s['email']) }}" class="field @error('email') field-error @enderror">
                    @error('email')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                </div>
            </div>
        </fieldset>

        <fieldset class="space-y-4 pt-4 border-t border-mist-200">
            <legend class="font-serif font-bold text-lg text-ink-900 mb-1">Rekening Pembayaran</legend>
            <div class="grid sm:grid-cols-3 gap-4">
                <div>
                    <label for="bank_name" class="label">Bank *</label>
                    <input type="text" id="bank_name" name="bank_name" value="{{ old('bank_name', $s['bank_name']) }}" class="field @error('bank_name') field-error @enderror" required>
                    @error('bank_name')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="bank_account_number" class="label">Nomor rekening *</label>
                    <input type="text" id="bank_account_number" name="bank_account_number" value="{{ old('bank_account_number', $s['bank_account_number']) }}" class="field @error('bank_account_number') field-error @enderror" required>
                    @error('bank_account_number')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="bank_account_name" class="label">Atas nama *</label>
                    <input type="text" id="bank_account_name" name="bank_account_name" value="{{ old('bank_account_name', $s['bank_account_name']) }}" class="field @error('bank_account_name') field-error @enderror" required>
                    @error('bank_account_name')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                </div>
            </div>
            <div>
                <label for="payment_window_minutes" class="label">Batas waktu bayar (menit) *</label>
                <input type="number" id="payment_window_minutes" name="payment_window_minutes" min="15" max="1440" value="{{ old('payment_window_minutes', $s['payment_window']) }}" class="field !w-40 @error('payment_window_minutes') field-error @enderror" required>
                @error('payment_window_minutes')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                <p class="text-xs text-ink-500 mt-1">Pesanan yang belum dibayar melewati batas ini otomatis kedaluwarsa dan stok dilepas.</p>
            </div>
            <div>
                <label for="late_fee_percent" class="label">Denda keterlambatan (% harga sewa harian per hari) *</label>
                <input type="number" id="late_fee_percent" name="late_fee_percent" min="0" max="300" value="{{ old('late_fee_percent', $s['late_fee_percent']) }}" class="field !w-40 @error('late_fee_percent') field-error @enderror" required>
                @error('late_fee_percent')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                <p class="text-xs text-ink-500 mt-1">Contoh: 50 berarti telat 1 hari = 50% dari harga sewa per hari barang tersebut. Denda dipotong dari deposit.</p>
            </div>
            <div>
                <label for="qris_image" class="label">Gambar QRIS (opsional)</label>
                @if($s['qris_image'])
                    <img src="{{ asset($s['qris_image']) }}" alt="QRIS saat ini" class="w-32 h-32 object-contain bg-white border border-mist-200 rounded-lg mb-2">
                    <label class="flex items-center gap-2 text-sm text-ink-700 mb-2"><input type="checkbox" name="remove_qris" value="1"> Hapus QRIS</label>
                @endif
                <input type="file" id="qris_image" name="qris_image" accept="image/jpeg,image/png,image/webp" class="w-full text-sm text-ink-500 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-gold-100 file:text-gold-800 hover:file:bg-gold-200">
                <p class="text-xs text-ink-500 mt-1">Bila diunggah, pelanggan bisa memilih QRIS saat checkout.</p>
                @error('qris_image')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
            </div>
        </fieldset>

        <button type="submit" class="px-6 py-3 btn-gold text-sm">Simpan Pengaturan</button>
    </form>
@endsection
