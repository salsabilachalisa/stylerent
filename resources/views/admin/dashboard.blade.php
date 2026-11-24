@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
    <h1 class="text-2xl font-serif font-bold text-pine-900 mb-6">Dashboard</h1>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        @foreach([
            ['Perlu verifikasi pembayaran', $stats['verifikasi'], 'fa-hourglass-half', 'text-gold-700', route('admin.orders.index', ['status' => 'menunggu_verifikasi'])],
            ['Perlu dikirim', $stats['perlu_kirim'], 'fa-truck', 'text-sky-700', route('admin.orders.index', ['status' => 'dibayar'])],
            ['Sedang disewa / dikirim', $stats['sedang_sewa'], 'fa-shirt', 'text-emerald-700', route('admin.orders.index')],
            ['Menunggu pembayaran', $stats['menunggu'], 'fa-clock', 'text-ink-700', route('admin.orders.index', ['status' => 'menunggu_pembayaran'])],
        ] as [$label, $value, $icon, $color, $url])
            <a href="{{ $url }}" class="card p-4 hover:border-gold-400 transition">
                <div class="flex items-center justify-between"><span class="text-xs text-ink-500 font-semibold">{{ $label }}</span><i class="fa-solid {{ $icon }} {{ $color }}" aria-hidden="true"></i></div>
                <div class="text-3xl font-bold font-serif text-ink-900 mt-2">{{ $value }}</div>
            </a>
        @endforeach
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <div class="card p-4"><div class="text-xs text-ink-500 font-semibold">Pendapatan sewa bulan ini</div><div class="text-xl font-bold font-serif text-gold-800 mt-2">{{ \App\Support\Fmt::rupiah($stats['pendapatan_bulan']) }}</div></div>
        <div class="card p-4"><div class="text-xs text-ink-500 font-semibold">Deposit ditahan</div><div class="text-xl font-bold font-serif text-ink-900 mt-2">{{ \App\Support\Fmt::rupiah($stats['deposit_ditahan']) }}</div></div>
        <div class="card p-4"><div class="text-xs text-ink-500 font-semibold">Jumlah produk</div><div class="text-xl font-bold font-serif text-ink-900 mt-2">{{ $stats['produk'] }}</div></div>
        <div class="card p-4"><div class="text-xs text-ink-500 font-semibold">Pelanggan terdaftar</div><div class="text-xl font-bold font-serif text-ink-900 mt-2">{{ $stats['pelanggan'] }}</div></div>
    </div>

    <div class="grid lg:grid-cols-2 gap-6">
        <section class="card p-5" aria-labelledby="aksi-title">
            <h2 id="aksi-title" class="font-serif font-bold text-lg text-pine-900 mb-3">Perlu Tindakan</h2>
            @forelse($perluTindakan as $o)
                <a href="{{ route('admin.orders.show', $o) }}" class="flex items-center justify-between gap-3 py-2.5 border-b border-mist-100 last:border-0 hover:bg-mist-50 -mx-2 px-2 rounded">
                    <div class="min-w-0">
                        <div class="font-mono font-bold text-sm text-ink-900">{{ $o->code }}</div>
                        <div class="text-xs text-ink-500 truncate">{{ $o->customer_name }} · {{ $o->items->pluck('product_name')->implode(', ') }}</div>
                    </div>
                    @include('partials.status', ['status' => $o->status])
                </a>
            @empty
                <p class="text-sm text-ink-500">Tidak ada pesanan yang menunggu tindakan.</p>
            @endforelse
        </section>

        <section class="card p-5" aria-labelledby="terbaru-title">
            <h2 id="terbaru-title" class="font-serif font-bold text-lg text-pine-900 mb-3">Pesanan Terbaru</h2>
            @forelse($recent as $o)
                <a href="{{ route('admin.orders.show', $o) }}" class="flex items-center justify-between gap-3 py-2.5 border-b border-mist-100 last:border-0 hover:bg-mist-50 -mx-2 px-2 rounded">
                    <div class="min-w-0">
                        <div class="font-mono font-bold text-sm text-ink-900">{{ $o->code }}</div>
                        <div class="text-xs text-ink-500">{{ $o->customer_name }} · {{ \App\Support\Fmt::date($o->created_at) }}</div>
                    </div>
                    <div class="text-right"><div class="text-sm font-bold text-gold-800">{{ \App\Support\Fmt::rupiah($o->total) }}</div></div>
                </a>
            @empty
                <p class="text-sm text-ink-500">Belum ada pesanan.</p>
            @endforelse
        </section>
    </div>
@endsection
