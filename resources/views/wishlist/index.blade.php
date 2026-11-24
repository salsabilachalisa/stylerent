@extends('layouts.app')

@section('title', 'Wishlist')

@section('content')
    <div class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-10">
        <h1 class="text-3xl font-serif font-bold text-pine-900 mb-6 flex items-center gap-2">
            <i class="fa-solid fa-heart text-rose-500" aria-hidden="true"></i> Busana Favorit Anda
        </h1>
        @if($products->isEmpty())
            <div class="card text-center py-14">
                <p class="text-ink-500 text-sm">Belum ada barang di wishlist Anda.</p>
                <a href="{{ route('catalog') }}" class="inline-block mt-4 px-5 py-2.5 btn-gold text-sm">Lihat Katalog</a>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                @foreach($products as $p)
                    @include('partials.product-card', ['p' => $p, 'wishIds' => $wishIds])
                @endforeach
            </div>
        @endif
    </div>
@endsection
