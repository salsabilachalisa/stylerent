@extends('layouts.app')

@section('title', $product->name)
@section('description', \Illuminate\Support\Str::limit($product->description ?: ('Sewa ' . $product->name), 150))

@section('content')
    <div class="max-w-6xl mx-auto w-full px-4 sm:px-6 lg:px-8 py-10">
        <nav class="text-sm text-ink-500 mb-6" aria-label="Breadcrumb">
            <a href="{{ route('home') }}" class="hover:text-gold-700">Beranda</a> /
            <a href="{{ route('catalog') }}" class="hover:text-gold-700">Katalog</a> /
            <span class="text-ink-900">{{ $product->name }}</span>
        </nav>

        <div class="grid md:grid-cols-2 gap-10">
            <div>
                <div class="card overflow-hidden">
                    <img src="{{ $product->image_url }}" alt="{{ $product->name }} — {{ $product->category }}" width="600" height="750" class="w-full object-cover aspect-[4/5]">
                </div>
                @if($product->description)
                    <p class="text-ink-700 leading-relaxed mt-6">{{ $product->description }}</p>
                @endif
            </div>

            <div>
                <span class="text-xs font-bold text-gold-700 uppercase tracking-wider">{{ $product->category }} · {{ $product->gender }}</span>
                <h1 class="font-serif font-bold text-3xl text-pine-900 mt-1">{{ $product->name }}</h1>
                <div class="flex items-center gap-1.5 text-sm text-ink-700 mt-2">
                    @if($product->reviews_count > 0)
                        <i class="fa-solid fa-star text-gold-500" aria-hidden="true"></i><b>{{ number_format($product->reviews_avg_rating, 1) }}</b>
                        <span class="text-ink-500">({{ $product->reviews_count }} ulasan)</span>
                    @else
                        <span class="text-ink-500">Belum ada ulasan</span>
                    @endif
                </div>
                <div class="mt-3 text-2xl font-bold text-gold-800">{{ \App\Support\Fmt::rupiah($product->price) }}<span class="text-sm font-normal text-ink-500"> /hari</span></div>
                <div class="text-sm text-ink-500">Deposit refundable {{ \App\Support\Fmt::rupiah($product->deposit) }}</div>

                @if($product->sizes->isEmpty())
                    <p class="mt-6 p-4 rounded-xl bg-mist-100 text-ink-700 text-sm">Produk ini belum memiliki ukuran/stok.</p>
                @else
                    <form id="rent-form" method="POST" action="{{ route('cart.add') }}" class="mt-6 space-y-4"
                          data-url="{{ route('product.availability', $product) }}"
                          data-min-start="{{ $minStart }}" data-max-start="{{ $maxStart }}" data-max-days="{{ $maxDays }}"
                          data-price="{{ $product->price }}" data-deposit="{{ $product->deposit }}">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">

                        <fieldset>
                            <legend class="label">Pilih Ukuran</legend>
                            <div class="flex flex-wrap gap-2">
                                @foreach($product->sizes as $s)
                                    <label class="size-opt px-3.5 py-2 rounded-lg border border-mist-300 bg-white text-ink-700 text-sm font-semibold cursor-pointer min-w-11 text-center transition hover:border-gold-400 has-[:checked]:bg-gold-500 has-[:checked]:text-white has-[:checked]:border-gold-600 has-[:disabled]:bg-mist-100 has-[:disabled]:text-ink-400 has-[:disabled]:line-through has-[:disabled]:cursor-not-allowed has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-gold-400">
                                        <input type="radio" name="size" value="{{ $s->size }}" class="sr-only" {{ $loop->first ? 'checked' : '' }}>
                                        <span>{{ $s->size }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="label" for="start">Mulai</label>
                                <input type="date" id="start" name="start" class="field" value="{{ old('start', $defaultStart) }}" min="{{ $minStart }}" max="{{ $maxStart }}" required>
                            </div>
                            <div>
                                <label class="label" for="end">Selesai</label>
                                <input type="date" id="end" name="end" class="field" value="{{ old('end', $defaultEnd) }}" min="{{ \App\Services\RentalRules::addDays($defaultStart, 1) }}" required>
                            </div>
                        </div>
                        <p class="text-xs text-ink-500">Maks. {{ $maxDays }} hari. Ada jeda {{ \App\Services\RentalRules::BUFFER }} hari untuk pencucian setelah sewa.</p>

                        <p id="rent-error" class="text-sm text-rose-600 min-h-5" role="alert"></p>
                        <div id="availability" class="text-sm" role="status" aria-live="polite"></div>

                        <div class="p-4 rounded-xl bg-gold-50 border border-gold-200 text-sm space-y-1.5">
                            <div class="flex justify-between text-ink-700"><span>Durasi</span><b id="calc-days" class="text-ink-900">-</b></div>
                            <div class="flex justify-between text-ink-700"><span>Subtotal sewa</span><span id="calc-sub">-</span></div>
                            <div class="flex justify-between text-ink-700"><span>Deposit refundable</span><span>{{ \App\Support\Fmt::rupiah($product->deposit) }}</span></div>
                            <div class="flex justify-between font-bold text-ink-900 pt-2 border-t border-gold-200"><span>Estimasi total</span><span id="calc-total" class="text-gold-800">-</span></div>
                        </div>

                        <button type="submit" id="btn-add" class="w-full py-3.5 btn-gold text-sm flex items-center justify-center gap-2">
                            <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i> Tambah ke Keranjang
                        </button>
                    </form>
                @endif
            </div>
        </div>

        {{-- ULASAN --}}
        <section class="mt-14" aria-labelledby="ulasan-title">
            <h2 id="ulasan-title" class="font-serif font-bold text-2xl text-pine-900 mb-4">Ulasan Pelanggan</h2>
            @forelse($reviews as $r)
                <div class="card p-5 mb-3">
                    <div class="flex items-center justify-between gap-3">
                        <span class="font-semibold text-ink-900 text-sm">{{ $r->user->name }}</span>
                        <span class="text-gold-500 text-sm" aria-label="Rating {{ $r->rating }} dari 5">
                            @for($i = 1; $i <= 5; $i++)<i class="{{ $i <= $r->rating ? 'fa-solid' : 'fa-regular' }} fa-star" aria-hidden="true"></i>@endfor
                        </span>
                    </div>
                    @if($r->comment)<p class="text-sm text-ink-700 mt-2">{{ $r->comment }}</p>@endif
                    <p class="text-xs text-ink-500 mt-2">{{ \App\Support\Fmt::date($r->created_at) }}</p>
                </div>
            @empty
                <p class="text-sm text-ink-500">Belum ada ulasan. Ulasan bisa ditulis pelanggan setelah pesanan selesai.</p>
            @endforelse
        </section>

        @if($related->isNotEmpty())
            <section class="mt-14" aria-labelledby="terkait-title">
                <h2 id="terkait-title" class="font-serif font-bold text-2xl text-pine-900 mb-4">Produk Serupa</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                    @foreach($related as $p)
                        @include('partials.product-card', ['p' => $p, 'wishIds' => $wishIds])
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/product.js') }}"></script>
@endpush
