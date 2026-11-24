@extends('layouts.app')

@section('title', 'Checkout')

@section('content')
    <div class="max-w-5xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-10">
        <h1 class="text-3xl font-serif font-bold text-pine-900 mb-6">Checkout</h1>

        <div class="grid lg:grid-cols-5 gap-8">
            <form method="POST" action="{{ route('checkout.store') }}" enctype="multipart/form-data" class="lg:col-span-3 space-y-5 card p-6" novalidate>
                @csrf
                <h2 class="font-serif font-bold text-pine-900 text-xl">Detail Penyewa &amp; Pengiriman</h2>

                <div class="grid sm:grid-cols-2 gap-4">
                    <div>
                        <label for="customer_name" class="label">Nama Lengkap *</label>
                        <input type="text" id="customer_name" name="customer_name" value="{{ old('customer_name', $user->name) }}" autocomplete="name" placeholder="Sesuai KTP" class="field @error('customer_name') field-error @enderror" required>
                        @error('customer_name')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="phone" class="label">Nomor WhatsApp / HP *</label>
                        <input type="tel" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" autocomplete="tel" inputmode="tel" placeholder="08123456789" class="field @error('phone') field-error @enderror" required>
                        @error('phone')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <label for="address" class="label">Alamat Lengkap Pengiriman *</label>
                    <textarea id="address" name="address" rows="3" autocomplete="street-address" placeholder="Nama jalan, nomor rumah, kecamatan, kota..." class="field @error('address') field-error @enderror" required>{{ old('address', $user->address) }}</textarea>
                    @error('address')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                </div>

                <div>
                    <label for="ktp" class="label">Foto Identitas (KTP/SIM) *</label>
                    <input type="file" id="ktp" name="ktp" accept="image/jpeg,image/png,image/webp" class="w-full text-sm text-ink-500 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-gold-100 file:text-gold-800 hover:file:bg-gold-200" data-preview="ktp-preview" required>
                    <img id="ktp-preview" alt="Pratinjau foto identitas" class="hidden mt-2 w-32 h-20 rounded-lg object-cover border border-mist-300">
                    @error('ktp')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                    <p class="text-xs text-ink-500 mt-1">JPG/PNG/WebP, maks. 2 MB. Disimpan privat di server dan hanya bisa dilihat admin toko sebagai jaminan sewa.</p>
                </div>

                <fieldset>
                    <legend class="label mb-2">Metode Pembayaran *</legend>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="border border-mist-300 p-3 rounded-xl flex flex-col items-center gap-1 cursor-pointer hover:border-gold-400 transition has-[:checked]:border-gold-500 has-[:checked]:bg-gold-50 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-gold-400">
                            <input type="radio" name="payment_method" value="transfer" class="sr-only" {{ old('payment_method', 'transfer') === 'transfer' ? 'checked' : '' }}>
                            <i class="fa-solid fa-building-columns text-lg text-ink-900" aria-hidden="true"></i>
                            <span class="text-sm font-bold text-ink-900">Transfer Bank</span>
                        </label>
                        @if($store['qris_image'])
                            <label class="border border-mist-300 p-3 rounded-xl flex flex-col items-center gap-1 cursor-pointer hover:border-gold-400 transition has-[:checked]:border-gold-500 has-[:checked]:bg-gold-50 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-gold-400">
                                <input type="radio" name="payment_method" value="qris" class="sr-only" {{ old('payment_method') === 'qris' ? 'checked' : '' }}>
                                <i class="fa-solid fa-qrcode text-lg text-ink-900" aria-hidden="true"></i>
                                <span class="text-sm font-bold text-ink-900">QRIS</span>
                            </label>
                        @endif
                    </div>
                    @error('payment_method')<p class="text-xs text-rose-600 mt-1">{{ $message }}</p>@enderror
                    <p class="text-xs text-ink-500 mt-2">Detail rekening/QRIS tampil di halaman pesanan setelah Anda menekan tombol di bawah.</p>
                </fieldset>

                <label class="flex items-start gap-2 text-sm text-ink-700">
                    <input type="checkbox" name="agree" value="1" class="mt-1" {{ old('agree') ? 'checked' : '' }}>
                    <span>Saya menyetujui syarat &amp; ketentuan sewa (maksimal 14 hari, keterlambatan dihitung tambahan hari sewa, kerusakan berat dapat mengurangi deposit).</span>
                </label>
                @error('agree')<p class="text-xs text-rose-600">{{ $message }}</p>@enderror

                <button type="submit" class="w-full py-3.5 btn-gold text-sm flex items-center justify-center gap-2">
                    <i class="fa-solid fa-lock" aria-hidden="true"></i> Buat Pesanan &amp; Lanjut Bayar
                </button>
            </form>

            <aside class="lg:col-span-2 space-y-4" aria-label="Ringkasan pesanan">
                <div class="card p-5">
                    <h2 class="font-serif font-bold text-pine-900 text-lg mb-3">Ringkasan</h2>
                    <ul class="space-y-3 text-sm">
                        @foreach($lines as $l)
                            <li class="flex gap-3">
                                <img src="{{ $l['product']->image_url }}" alt="" width="56" height="56" class="w-14 h-14 rounded-lg object-cover">
                                <div class="flex-grow">
                                    <div class="font-semibold text-ink-900">{{ $l['product']->name }}</div>
                                    <div class="text-xs text-ink-500">Ukuran {{ $l['size'] }} · {{ $l['days'] }} hari · {{ \App\Support\Fmt::date($l['start']) }} – {{ \App\Support\Fmt::date($l['end']) }}</div>
                                </div>
                                <div class="font-bold text-ink-700 whitespace-nowrap">{{ \App\Support\Fmt::rupiah($l['price'] * $l['days']) }}</div>
                            </li>
                        @endforeach
                    </ul>
                </div>
                <div class="p-5 bg-gold-50 border border-gold-200 rounded-2xl space-y-2 text-sm">
                    <div class="flex justify-between text-ink-700"><span>Subtotal sewa</span><span>{{ \App\Support\Fmt::rupiah($pricing['subtotal']) }}</span></div>
                    <div class="flex justify-between text-ink-700"><span>Deposit (refundable)</span><span>{{ \App\Support\Fmt::rupiah($pricing['deposit']) }}</span></div>
                    @if($pricing['discount'] > 0)
                        <div class="flex justify-between text-emerald-700 font-medium"><span>Diskon voucher</span><span>-{{ \App\Support\Fmt::rupiah($pricing['discount']) }}</span></div>
                    @endif
                    <div class="pt-2 border-t border-gold-200 flex justify-between text-lg font-bold text-ink-900"><span>Total</span><span class="text-gold-800">{{ \App\Support\Fmt::rupiah($pricing['total']) }}</span></div>
                </div>
                <a href="{{ route('cart.index') }}" class="block text-center text-sm text-gold-700 underline">&larr; Kembali ke keranjang</a>
            </aside>
        </div>
    </div>
@endsection
