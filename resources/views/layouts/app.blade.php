@php
    $store = \App\Support\Store::info();
    $cartCount = \App\Services\CartService::count();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Penyewaan Busana & Sepatu Premium') — {{ $store['name'] }}</title>
    <meta name="description" content="@yield('description', 'Sewa gaun malam, tuxedo, kebaya modern, dan sepatu desainer untuk pria & wanita. Cek ketersediaan per tanggal, deposit refundable, invoice digital.')">
    <meta name="theme-color" content="#fdfcf9">
    <link rel="icon" href="{{ asset('images/logo-stylerent.png') }}">
    <link rel="stylesheet" href="{{ asset('css/fontawesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    @stack('head')
</head>
<body class="min-h-screen flex flex-col">
    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] focus:bg-white focus:px-4 focus:py-2 focus:rounded-lg focus:shadow-lg">Lewati ke konten</a>

    <header class="bg-white/90 backdrop-blur-md sticky top-0 z-40 border-b border-gold-200 shadow-sm no-print">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-20 flex items-center justify-between">
            <a href="{{ route('home') }}" class="flex items-center gap-2 sm:gap-3 group" aria-label="{{ $store['name'] }} — beranda">
    <img src="{{ asset('images/logo-stylerent.png') }}" alt="{{ $store['name'] }}" class="w-10 h-10 sm:w-11 sm:h-11 object-contain mix-blend-multiply group-hover:scale-105 transition-transform">
    <div>
        <span class="text-xl sm:text-2xl font-bold font-serif tracking-tight text-ink-900 block leading-none">{{ $store['name'] }}</span>
        <span class="hidden sm:block text-xs text-gold-700 tracking-widest uppercase font-semibold">{{ $store['tagline'] }}</span>
    </div>
            </a>

            <nav class="hidden lg:flex items-center gap-7 text-sm font-medium text-ink-700" aria-label="Navigasi utama">
                <a href="{{ route('catalog') }}" class="hover:text-gold-700 transition-colors">Katalog</a>
                <a href="{{ route('home') }}#cara-sewa" class="hover:text-gold-700 transition-colors">Cara Sewa</a>
                <a href="{{ route('home') }}#ukuran" class="hover:text-gold-700 transition-colors">Panduan Ukuran</a>
                <a href="{{ route('home') }}#faq" class="hover:text-gold-700 transition-colors">FAQ</a>
                <a href="{{ route('home') }}#kontak" class="hover:text-gold-700 transition-colors">Kontak</a>
            </nav>

            <div class="flex items-center gap-1.5 sm:gap-2.5">
                <a href="{{ route('wishlist.index') }}" aria-label="Wishlist" class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-white border border-mist-300 text-ink-700 hover:text-gold-700 hover:border-gold-400 transition flex items-center justify-center">
                    <i class="fa-regular fa-heart text-lg" aria-hidden="true"></i>
                </a>
                <a href="{{ route('orders.index') }}" aria-label="Pesanan saya" class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-white border border-mist-300 text-ink-700 hover:text-gold-700 hover:border-gold-400 transition flex items-center justify-center">
                    <i class="fa-solid fa-clipboard-list text-lg" aria-hidden="true"></i>
                </a>
                <a href="{{ route('cart.index') }}" aria-label="Keranjang, {{ $cartCount }} item" class="flex items-center gap-2 px-3 sm:px-4 h-10 sm:h-11 btn-gold text-sm">
                    <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i>
                    <span class="hidden sm:inline">Keranjang</span>
                    <span class="min-w-5 h-5 px-1 bg-white text-gold-800 text-xs font-bold rounded-full flex items-center justify-center" aria-hidden="true">{{ $cartCount }}</span>
                </a>
                @auth
                    <div class="hidden md:flex items-center gap-2 pl-2 ml-1 border-l border-mist-300">
                        @if(auth()->user()->isAdmin())
                            <a href="{{ route('admin.dashboard') }}" class="text-sm font-semibold text-gold-700 hover:underline">Admin</a>
                        @endif
                        <span class="text-sm text-ink-700 max-w-[8rem] truncate">{{ auth()->user()->name }}</span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="text-sm text-ink-500 hover:text-rose-600 underline">Keluar</button>
                        </form>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="hidden md:inline-flex px-4 h-11 items-center btn-soft text-sm">Masuk</a>
                @endauth
                <button type="button" id="menu-toggle" aria-expanded="false" aria-controls="mobile-menu" aria-label="Buka menu" class="lg:hidden w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-white border border-mist-300 text-ink-700 hover:border-gold-400">
                    <i class="fa-solid fa-bars" aria-hidden="true"></i>
                </button>
            </div>
        </div>
        <nav id="mobile-menu" class="hidden lg:hidden border-t border-mist-200 bg-white px-4 py-3 text-sm font-medium text-ink-700" aria-label="Navigasi seluler">
            <a href="{{ route('catalog') }}" class="block py-2.5">Katalog</a>
            <a href="{{ route('home') }}#cara-sewa" class="block py-2.5">Cara Sewa</a>
            <a href="{{ route('home') }}#ukuran" class="block py-2.5">Panduan Ukuran</a>
            <a href="{{ route('home') }}#faq" class="block py-2.5">FAQ</a>
            <a href="{{ route('home') }}#kontak" class="block py-2.5">Kontak</a>
            @auth
                @if(auth()->user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="block py-2.5 text-gold-700 font-semibold">Panel Admin</a>
                @endif
                <form method="POST" action="{{ route('logout') }}" class="py-2.5">
                    @csrf
                    <button type="submit" class="text-rose-600 underline">Keluar ({{ auth()->user()->name }})</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="block py-2.5 text-gold-700 font-semibold">Masuk / Daftar</a>
            @endauth
        </nav>
    </header>

    <main id="konten" class="flex-grow">
        @include('partials.flash')
        @yield('content')
    </main>

    <footer id="kontak" class="bg-mist-100 text-ink-700 py-12 border-t-2 border-gold-400 no-print">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 md:grid-cols-4 gap-8">
            <div class="space-y-4 md:col-span-2">
                <div class="flex items-center gap-3">
                   <img src="{{ asset('images/logo-stylerent.png') }}" alt="{{ $store['name'] }}" class="w-9 h-9 object-contain mix-blend-multiply">
                    <span class="text-xl font-bold font-serif text-pine-900">{{ $store['name'] }}</span>
                </div>
                <p class="text-sm text-ink-500 max-w-sm leading-relaxed">Penyewaan gaun, tuxedo, kebaya, dan sepatu eksklusif untuk pria dan wanita dengan reservasi online per tanggal.</p>
                <p class="text-xs text-ink-500">&copy; {{ date('Y') }} {{ $store['name'] }}. Seluruh hak cipta dilindungi.</p>
            </div>
            <div>
                <h2 class="text-pine-900 font-semibold text-sm mb-3">Hubungi Kami</h2>
                <ul class="space-y-2 text-sm text-ink-700">
                    <li><i class="fa-solid fa-location-dot text-gold-600 w-5" aria-hidden="true"></i> {{ $store['address'] }}</li>
                    @if($store['phone'])<li><i class="fa-solid fa-phone text-gold-600 w-5" aria-hidden="true"></i> {{ $store['phone'] }}</li>@endif
                    @if($store['email'])<li><i class="fa-solid fa-envelope text-gold-600 w-5" aria-hidden="true"></i> {{ $store['email'] }}</li>@endif
                </ul>
            </div>
            <nav aria-label="Tautan">
                <h2 class="text-pine-900 font-semibold text-sm mb-3">Bantuan</h2>
                <ul class="space-y-2 text-sm">
                    <li><a href="{{ route('catalog') }}" class="hover:text-gold-700">Katalog</a></li>
                    <li><a href="{{ route('home') }}#ukuran" class="hover:text-gold-700">Panduan Ukuran</a></li>
                    <li><a href="{{ route('home') }}#faq" class="hover:text-gold-700">Kebijakan &amp; FAQ</a></li>
                    <li><a href="{{ route('orders.index') }}" class="hover:text-gold-700">Lacak Pesanan</a></li>
                </ul>
            </nav>
        </div>
    </footer>

    <script src="{{ asset('js/site.js') }}"></script>
    @stack('scripts')
</body>
</html>
