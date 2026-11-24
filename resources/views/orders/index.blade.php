@extends('layouts.app')

@section('title', 'Pesanan Saya')

@section('content')
    <div class="max-w-4xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-10">
        <h1 class="text-3xl font-serif font-bold text-pine-900 mb-6 flex items-center gap-2">
            <i class="fa-solid fa-clipboard-list text-gold-500" aria-hidden="true"></i> Pesanan Saya
        </h1>

        @forelse($orders as $o)
            <a href="{{ route('orders.show', $o) }}" class="card p-4 mb-3 flex flex-wrap items-center gap-3 hover:border-gold-400 transition">
                <div class="flex-grow min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-mono font-bold text-ink-900">{{ $o->code }}</span>
                        @include('partials.status', ['status' => $o->status])
                    </div>
                    <div class="text-sm text-ink-500 mt-1">
                        {{ $o->items->count() }} item · {{ \App\Support\Fmt::date($o->created_at) }} ·
                        {{ $o->items->pluck('product_name')->take(2)->implode(', ') }}{{ $o->items->count() > 2 ? ', …' : '' }}
                    </div>
                </div>
                <div class="font-bold text-gold-800">{{ \App\Support\Fmt::rupiah($o->total) }}</div>
                <i class="fa-solid fa-chevron-right text-ink-400" aria-hidden="true"></i>
            </a>
        @empty
            <div class="card text-center py-14">
                <p class="text-ink-500 text-sm">Belum ada pesanan. Pilih busana dari katalog untuk mulai menyewa.</p>
                <a href="{{ route('catalog') }}" class="inline-block mt-4 px-5 py-2.5 btn-gold text-sm">Lihat Katalog</a>
            </div>
        @endforelse

        @include('partials.pager', ['paginator' => $orders])
    </div>
@endsection
