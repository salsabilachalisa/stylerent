@extends('layouts.app')

@section('title', 'Keranjang')

@section('content')
    <div class="max-w-4xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-10">
        <h1 class="text-3xl font-serif font-bold text-pine-900 mb-6 flex items-center gap-2">
            <i class="fa-solid fa-bag-shopping text-gold-500" aria-hidden="true"></i> Keranjang
        </h1>

        @if(empty($lines))
            <div class="card text-center py-14">
                <i class="fa-solid fa-basket-shopping text-5xl text-mist-300 mb-3 block" aria-hidden="true"></i>
                <p class="text-ink-500 font-medium text-sm">Keranjang sewa Anda masih kosong.</p>
                <a href="{{ route('catalog') }}" class="inline-block mt-4 px-5 py-2.5 btn-gold text-sm">Lihat Katalog</a>
            </div>
        @else
            <ul class="space-y-3">
                @foreach($lines as $l)
                    <li class="card p-4 flex items-center gap-4 {{ $l['problem'] ? '!border-rose-300 !bg-rose-50' : '' }}">
                        @if($l['product'])
                            <img src="{{ $l['product']->image_url }}" alt="{{ $l['product']->name }}" width="80" height="80" class="w-20 h-20 rounded-lg object-cover">
                        @endif
                        <div class="flex-grow min-w-0">
                            <h2 class="font-bold text-pine-900">{{ $l['product'] ? $l['product']->name : 'Produk tidak tersedia' }}</h2>
                            <div class="text-sm text-ink-500 flex flex-wrap gap-x-4 mt-0.5">
                                <span>Ukuran: <b class="text-ink-700">{{ $l['size'] }}</b></span>
                                <span>{{ $l['days'] }} hari ({{ \App\Support\Fmt::date($l['start']) }} – {{ \App\Support\Fmt::date($l['end']) }})</span>
                            </div>
                            <div class="text-sm font-bold text-gold-800 mt-1">
                                {{ \App\Support\Fmt::rupiah($l['price'] * $l['days']) }}
                                <span class="text-xs text-ink-500 font-normal">+ deposit {{ \App\Support\Fmt::rupiah($l['deposit']) }}</span>
                            </div>
                            @if($l['problem'])
                                <p class="text-sm text-rose-700 mt-1" role="alert">{{ $l['problem'] }}</p>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('cart.remove', $l['key']) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" aria-label="Hapus dari keranjang" class="w-10 h-10 text-ink-500 hover:text-rose-600"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>
                        </form>
                    </li>
                @endforeach
            </ul>

            <div class="card p-4 mt-6">
                @if($voucher)
                    <div class="flex items-center justify-between gap-3 text-sm">
                        <span class="text-emerald-700"><i class="fa-solid fa-ticket" aria-hidden="true"></i> Voucher <b>{{ $voucher->code }}</b>: {{ $voucher->description() }}</span>
                        <form method="POST" action="{{ route('cart.voucher.remove') }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="underline text-ink-500 hover:text-rose-600">Hapus</button>
                        </form>
                    </div>
                    @if($pricing['voucher_message'])
                        <p class="text-sm text-rose-700 mt-2">{{ $pricing['voucher_message'] }}</p>
                    @endif
                @else
                    <form method="POST" action="{{ route('cart.voucher') }}" class="flex items-center gap-2">
                        @csrf
                        <i class="fa-solid fa-ticket text-gold-700" aria-hidden="true"></i>
                        <label for="code" class="sr-only">Kode voucher</label>
                        <input type="text" id="code" name="code" placeholder="Kode voucher (coba: STYLERENT10)" autocomplete="off" class="field !py-2 flex-grow">
                        <button type="submit" class="px-4 py-2 btn-gold text-sm">Pakai</button>
                    </form>
                @endif
            </div>

            <div class="p-5 mt-6 bg-gold-50 border border-gold-200 rounded-2xl space-y-2 text-sm">
                <div class="flex justify-between text-ink-700"><span>Subtotal sewa</span><span>{{ \App\Support\Fmt::rupiah($pricing['subtotal']) }}</span></div>
                <div class="flex justify-between text-ink-700"><span>Total deposit (refundable)</span><span>{{ \App\Support\Fmt::rupiah($pricing['deposit']) }}</span></div>
                @if($pricing['discount'] > 0)
                    <div class="flex justify-between text-emerald-700 font-medium"><span>Diskon voucher</span><span>-{{ \App\Support\Fmt::rupiah($pricing['discount']) }}</span></div>
                @endif
                <div class="pt-2 border-t border-gold-200 flex justify-between text-lg font-bold text-ink-900"><span>Total pembayaran</span><span class="text-gold-800">{{ \App\Support\Fmt::rupiah($pricing['total']) }}</span></div>
            </div>

            <div class="flex flex-col sm:flex-row gap-3 mt-6">
                <a href="{{ route('catalog') }}" class="px-6 py-3.5 btn-soft text-sm text-center">Tambah Item Lain</a>
                @if($has_problem)
                    <span class="flex-1 px-6 py-3.5 rounded-xl bg-mist-100 text-ink-500 text-sm text-center">Hapus item bermasalah untuk melanjutkan</span>
                @else
                    <a href="{{ route('checkout.show') }}" class="flex-1 px-6 py-3.5 btn-gold text-sm text-center">Lanjut ke Checkout</a>
                @endif
            </div>
            @guest
                <p class="text-xs text-ink-500 mt-3">Anda akan diminta masuk atau mendaftar saat checkout.</p>
            @endguest
        @endif
    </div>
@endsection
