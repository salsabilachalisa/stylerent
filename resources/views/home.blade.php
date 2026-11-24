@extends('layouts.app')

@section('title', 'Penyewaan Busana & Sepatu Premium')

@section('content')
    {{-- HERO --}}
    <section class="relative overflow-hidden py-16 lg:py-24 border-b border-mist-200 bg-gradient-to-br from-white via-gold-50 to-mist-100">
        <div class="absolute -top-24 -right-24 w-96 h-96 rounded-full bg-gold-200/40 blur-3xl" aria-hidden="true"></div>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
            <div class="grid lg:grid-cols-12 gap-12 items-center">
                <div class="lg:col-span-7 space-y-6">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white border border-gold-300 text-gold-700 text-xs font-semibold uppercase tracking-wider">
                        <i class="fa-solid fa-gem" aria-hidden="true"></i> Reservasi Online Per Tanggal
                    </div>
                    <h1 class="text-4xl sm:text-5xl lg:text-6xl font-serif font-bold text-pine-900 leading-tight">Tampil Memukau di Setiap Momen Spesial Anda.</h1>
                    <p class="text-ink-700 text-base sm:text-lg max-w-2xl leading-relaxed">
                        Sewa gaun malam, tuxedo, kebaya modern, hingga sepatu desainer untuk pria &amp; wanita. Pilih tanggal, cek ketersediaan langsung, bayar dengan transfer, dan pantau pesanan dari akun Anda.
                    </p>
                    <div class="flex flex-wrap gap-4 pt-2">
                        <a href="{{ route('catalog') }}" class="px-7 py-3.5 btn-gold text-sm flex items-center gap-2">Eksplor Koleksi <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
                        <a href="#cara-sewa" class="px-7 py-3.5 btn-soft text-sm">Pelajari Alur Sewa</a>
                    </div>
                    <dl class="grid grid-cols-3 gap-3 sm:gap-6 pt-6 border-t border-gold-200 text-ink-500 text-sm">
                        <div><dd class="text-2xl font-bold text-ink-900 font-serif">{{ $featured->count() }}+</dd><dd>Koleksi Pilihan</dd></div>
                        <div><dd class="text-2xl font-bold text-ink-900 font-serif">{{ $featured->count() ? \App\Support\Fmt::rupiah($featured->min('price')) : '-' }}</dd><dd>Mulai / hari</dd></div>
                        <div><dd class="text-2xl font-bold text-ink-900 font-serif">100%</dd><dd>Deposit Refundable</dd></div>
                    </dl>
                </div>
                <div class="lg:col-span-5">
                    @php $hero = $featured->first(); @endphp
                    @if($hero)
                        <a href="{{ route('product.show', $hero) }}" class="block relative mx-auto max-w-md rounded-2xl overflow-hidden shadow-xl border border-gold-200 bg-white">
                            <img src="{{ $hero->image_url }}" alt="{{ $hero->name }}" width="600" height="750" class="w-full h-[450px] object-cover object-center">
                            <div class="absolute bottom-5 left-5 right-5 p-4 rounded-xl bg-white/95 border border-gold-200 shadow-md flex items-center justify-between gap-3">
                                <div>
                                    <span class="text-xs text-gold-700 font-semibold uppercase tracking-wider block">Koleksi Terbaru</span>
                                    <span class="text-ink-900 font-serif font-bold text-base">{{ $hero->name }}</span>
                                </div>
                                <span class="px-3 py-1 rounded-lg bg-gold-100 text-gold-800 font-bold text-xs border border-gold-300 whitespace-nowrap">{{ \App\Support\Fmt::rupiah($hero->price) }}/hari</span>
                            </div>
                        </a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- KOLEKSI --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
        <div class="flex items-end justify-between gap-4 mb-8">
            <div>
                <span class="text-gold-700 font-bold text-xs uppercase tracking-widest block mb-1">Koleksi Eksklusif</span>
                <h2 class="text-3xl font-serif font-bold text-pine-900">Pilihan Terbaru</h2>
            </div>
            <a href="{{ route('catalog') }}" class="text-sm font-semibold text-gold-700 hover:underline">Lihat semua &rarr;</a>
        </div>
        @if($featured->isEmpty())
            <p class="card p-8 text-center text-ink-500">Belum ada produk. Admin dapat menambahkannya dari panel admin.</p>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                @foreach($featured as $p)
                    @include('partials.product-card', ['p' => $p, 'wishIds' => $wishIds])
                @endforeach
            </div>
        @endif
    </section>

    {{-- CARA SEWA --}}
    <section id="cara-sewa" class="bg-mist-100 py-16 border-t border-mist-200">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center max-w-2xl mx-auto mb-12">
                <span class="text-gold-700 font-bold text-xs uppercase tracking-widest block mb-2">Sistem Sewa</span>
                <h2 class="text-3xl font-serif font-bold text-pine-900">4 Langkah Mudah Menyewa</h2>
            </div>
            <ol class="grid md:grid-cols-4 gap-6">
                @foreach([
                    ['01', 'Pilih Busana & Tanggal', 'Pilih ukuran dan tanggal sewa. Ketersediaan dicek otomatis per tanggal.'],
                    ['02', 'Daftar & Isi Data', 'Buat akun, isi alamat pengiriman, dan unggah foto KTP/SIM sebagai jaminan.'],
                    ['03', 'Transfer & Unggah Bukti', 'Transfer sesuai total pesanan, lalu unggah bukti. Admin memverifikasi pembayaran Anda.'],
                    ['04', 'Terima & Kembalikan', 'Barang dikirim siap pakai. Setelah dikembalikan, deposit dikembalikan ke Anda.'],
                ] as $step)
                    <li class="card p-6">
                        <div class="w-12 h-12 rounded-xl gold-gradient flex items-center justify-center text-gold-800 font-bold text-lg mb-4" aria-hidden="true">{{ $step[0] }}</div>
                        <h3 class="text-lg font-bold text-ink-900 mb-2">{{ $step[1] }}</h3>
                        <p class="text-ink-500 text-sm leading-relaxed">{{ $step[2] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- PANDUAN UKURAN --}}
    <section id="ukuran" class="bg-white py-16 border-t border-mist-200">
        <div class="max-w-5xl mx-auto px-4 sm:px-6">
            <div class="text-center mb-10">
                <span class="text-gold-700 font-bold text-xs uppercase tracking-widest block mb-1">Panduan Ukuran</span>
                <h2 class="text-3xl font-serif font-bold text-pine-900">Temukan Ukuran yang Pas</h2>
                <p class="text-ink-500 text-sm mt-2">Ukuran bersifat perkiraan; bila di antara dua ukuran, pilih yang lebih besar.</p>
            </div>
            <div class="grid md:grid-cols-2 gap-6">
                <div class="card overflow-hidden">
                    <table class="w-full text-sm text-left">
                        <caption class="text-left font-bold text-ink-900 p-4 bg-gold-50 border-b border-gold-200">Busana (cm)</caption>
                        <thead class="bg-mist-100 text-ink-700"><tr><th scope="col" class="p-3">Ukuran</th><th scope="col" class="p-3">Lingkar dada</th><th scope="col" class="p-3">Lingkar pinggang</th></tr></thead>
                        <tbody class="divide-y divide-mist-200 text-ink-700">
                            <tr><th scope="row" class="p-3 font-semibold">S</th><td class="p-3">84–90</td><td class="p-3">66–72</td></tr>
                            <tr><th scope="row" class="p-3 font-semibold">M</th><td class="p-3">92–98</td><td class="p-3">74–80</td></tr>
                            <tr><th scope="row" class="p-3 font-semibold">L</th><td class="p-3">100–106</td><td class="p-3">82–88</td></tr>
                            <tr><th scope="row" class="p-3 font-semibold">XL</th><td class="p-3">108–114</td><td class="p-3">90–96</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="card overflow-hidden">
                    <table class="w-full text-sm text-left">
                        <caption class="text-left font-bold text-ink-900 p-4 bg-gold-50 border-b border-gold-200">Sepatu (EU → panjang kaki)</caption>
                        <thead class="bg-mist-100 text-ink-700"><tr><th scope="col" class="p-3">Ukuran EU</th><th scope="col" class="p-3">Panjang kaki (cm)</th></tr></thead>
                        <tbody class="divide-y divide-mist-200 text-ink-700">
                            <tr><th scope="row" class="p-3 font-semibold">36 – 37</th><td class="p-3">22,5 – 23,5</td></tr>
                            <tr><th scope="row" class="p-3 font-semibold">38 – 39</th><td class="p-3">24,0 – 24,5</td></tr>
                            <tr><th scope="row" class="p-3 font-semibold">40 – 41</th><td class="p-3">25,5 – 26,0</td></tr>
                            <tr><th scope="row" class="p-3 font-semibold">42 – 44</th><td class="p-3">26,5 – 28,0</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    {{-- ULASAN PELANGGAN (hanya tampil jika ada ulasan asli di database) --}}
    @if($reviews->isNotEmpty())
        <section id="testimoni" class="bg-gold-50/60 py-16 border-t border-gold-100">
            <div class="max-w-6xl mx-auto px-4 sm:px-6">
                <div class="text-center mb-10">
                    <span class="text-gold-700 font-bold text-xs uppercase tracking-widest block mb-1">Ulasan</span>
                    <h2 class="text-3xl font-serif font-bold text-pine-900">Kata Pelanggan</h2>
                </div>
                <div class="grid md:grid-cols-3 gap-6">
                    @foreach($reviews as $r)
                        <figure class="card p-6">
                            <div class="text-gold-500 mb-3" aria-label="Rating {{ $r->rating }} dari 5">
                                @for($i = 1; $i <= 5; $i++)
                                    <i class="{{ $i <= $r->rating ? 'fa-solid' : 'fa-regular' }} fa-star" aria-hidden="true"></i>
                                @endfor
                            </div>
                            <blockquote class="text-ink-700 text-sm leading-relaxed">“{{ $r->comment }}”</blockquote>
                            <figcaption class="mt-4 text-sm font-semibold text-ink-900">{{ $r->user->name }}
                                <span class="block text-xs font-normal text-ink-500">{{ $r->product->name }}</span>
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- FAQ --}}
    <section id="faq" class="py-16 bg-white border-t border-mist-200">
        <div class="max-w-4xl mx-auto px-4 sm:px-6">
            <div class="text-center mb-10">
                <span class="text-gold-700 font-bold text-xs uppercase tracking-widest block mb-1">Pertanyaan Umum</span>
                <h2 class="text-3xl font-serif font-bold text-pine-900">Pertanyaan Sering Diajukan</h2>
            </div>
            <div class="space-y-4">
                @foreach([
                    ['Bagaimana kebersihan busana dan sepatu dijaga?', 'Setiap item dicuci/dry clean dan disterilkan sebelum dan sesudah disewakan. Karena itu ada jeda 1 hari setelah masa sewa sebelum item dapat dipesan kembali.'],
                    ['Bagaimana sistem deposit keamanan?', 'Setiap barang memiliki deposit sendiri (tertera di halaman produk). Deposit dikembalikan penuh setelah barang kembali dalam kondisi baik; kerusakan berat dapat mengurangi deposit.'],
                    ['Bagaimana cara membayar?', 'Transfer ke rekening toko sesuai total pesanan, lalu unggah bukti transfer di halaman pesanan. Pesanan dikonfirmasi setelah admin memverifikasi pembayaran. Pesanan yang tidak dibayar sampai batas waktu dibatalkan otomatis dan stok dilepas.'],
                    ['Bagaimana jika ukurannya tidak pas?', 'Gunakan panduan ukuran di atas sebelum memesan. Penukaran ukuran dapat diajukan dalam 12 jam setelah barang diterima, selama stok ukuran pengganti tersedia pada tanggal yang sama.'],
                    ['Kebijakan pengembalian dan keterlambatan', 'Kurir menjemput barang pada tanggal selesai sewa. Keterlambatan dihitung sebagai tambahan hari sewa. Maksimal durasi sewa 14 hari per barang.'],
                    ['Apakah foto KTP saya aman?', 'Foto KTP/SIM hanya dipakai sebagai jaminan sewa, disimpan di penyimpanan privat server (tidak bisa diakses publik), dan hanya dapat dilihat oleh admin toko.'],
                ] as $faq)
                    <details class="group bg-mist-50 p-5 rounded-2xl border border-mist-200">
                        <summary class="flex items-center justify-between gap-3 cursor-pointer font-bold text-ink-900 text-sm sm:text-base list-none">
                            {{ $faq[0] }}
                            <i class="fa-solid fa-chevron-down text-xs text-gold-700 group-open:-rotate-180 transition-transform" aria-hidden="true"></i>
                        </summary>
                        <p class="mt-3 text-ink-700 text-sm leading-relaxed">{{ $faq[1] }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>
@endsection
