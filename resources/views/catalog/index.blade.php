@extends('layouts.app')

@section('title', 'Katalog Busana & Sepatu')

@section('content')
    <div class="max-w-7xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-12">
        <div class="flex flex-col md:flex-row md:items-end justify-between mb-8 gap-4">
            <div>
                <span class="text-gold-700 font-bold text-xs uppercase tracking-widest block mb-1">Koleksi Eksklusif</span>
                <h1 class="text-3xl font-serif font-bold text-pine-900">Temukan Busana &amp; Sepatu Pilihan</h1>
            </div>
            <p class="text-ink-500 text-sm">Menampilkan <span class="font-bold text-ink-900">{{ $products->total() }}</span> produk</p>
        </div>

        <form method="GET" action="{{ route('catalog') }}" data-autosubmit class="card p-5 mb-8" role="search" aria-label="Filter katalog">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                <div class="relative lg:col-span-2">
                    <label for="q" class="sr-only">Cari produk</label>
                    <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-ink-400 text-sm" aria-hidden="true"></i>
                    <input type="search" id="q" name="q" value="{{ $filters['q'] }}" placeholder="Cari gaun, jas, sepatu..." class="field pl-10" autocomplete="off">
                </div>
                <div>
                    <label for="gender" class="sr-only">Gender</label>
                    <select id="gender" name="gender" class="field">
                        <option value="all">Semua Gender</option>
                        @foreach(['Pria', 'Wanita', 'Unisex'] as $g)
                            <option value="{{ $g }}" {{ $filters['gender'] === $g ? 'selected' : '' }}>{{ $g }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="category" class="sr-only">Jenis</label>
                    <select id="category" name="category" class="field">
                        <option value="all">Semua Jenis</option>
                        @foreach($categories as $c)
                            <option value="{{ $c }}" {{ $filters['category'] === $c ? 'selected' : '' }}>{{ $c }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="sort" class="sr-only">Urutkan</label>
                    <select id="sort" name="sort" class="field">
                        @foreach(['popular' => 'Terpopuler', 'newest' => 'Terbaru', 'price-low' => 'Harga terendah', 'price-high' => 'Harga tertinggi', 'rating' => 'Rating tertinggi'] as $val => $label)
                            <option value="{{ $val }}" {{ $filters['sort'] === $val ? 'selected' : '' }}>Urutkan: {{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="mt-4 flex gap-3">
                <button type="submit" class="px-5 py-2.5 btn-gold text-sm">Terapkan</button>
                <a href="{{ route('catalog') }}" class="px-5 py-2.5 btn-soft text-sm">Reset</a>
            </div>
        </form>

        @if($products->isEmpty())
            <div class="text-center py-16 card">
                <i class="fa-solid fa-shirt text-5xl text-mist-300 mb-4 block" aria-hidden="true"></i>
                <h2 class="text-lg font-bold text-pine-900">Tidak ada produk ditemukan</h2>
                <p class="text-ink-500 text-sm mt-1">Coba ubah kata kunci atau filter pencarian Anda.</p>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                @foreach($products as $p)
                    @include('partials.product-card', ['p' => $p, 'wishIds' => $wishIds])
                @endforeach
            </div>
            @include('partials.pager', ['paginator' => $products])
        @endif
    </div>
@endsection
