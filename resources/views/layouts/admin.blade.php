@php
    $store = \App\Support\Store::info();
    $nav = [
        ['admin.dashboard', 'Dashboard', 'fa-gauge', 'admin.dashboard'],
        ['admin.orders.index', 'Pesanan', 'fa-clipboard-list', 'admin.orders.*'],
        ['admin.logistics.index', 'Pengiriman', 'fa-truck-fast', 'admin.logistics.*'],
        ['admin.products.index', 'Produk & Stok', 'fa-shirt', 'admin.products.*'],
        ['admin.reports.index', 'Laporan', 'fa-chart-line', 'admin.reports.*'],
        ['admin.vouchers.index', 'Voucher', 'fa-ticket', 'admin.vouchers.*'],
        ['admin.customers.index', 'Pelanggan', 'fa-users', 'admin.customers.*'],
        ['admin.settings.edit', 'Pengaturan Toko', 'fa-gear', 'admin.settings.*'],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex,nofollow">
    <title>@yield('title', 'Admin') — Admin {{ $store['name'] }}</title>
    <link rel="icon" href="{{ asset('images/logo-stylerent.png') }}">
    <link rel="stylesheet" href="{{ asset('css/fontawesome.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body class="min-h-screen bg-mist-50 admin-ui">
    <header class="bg-white border-b border-gold-200 shadow-sm sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 font-serif font-bold text-xl text-ink-900">
                <img src="{{ asset('images/logo-stylerent.png') }}" alt="{{ $store['name'] }}" class="w-9 h-9 object-contain mix-blend-multiply">
                {{ $store['name'] }}
                <span class="text-xs font-sans font-semibold text-gold-700 border border-gold-300 rounded-full px-2 py-0.5">Admin</span>
            </a>
            <div class="flex items-center gap-4 text-sm">
                <a href="{{ route('home') }}" target="_blank" rel="noopener" class="text-ink-700 hover:text-gold-700 underline">Lihat toko</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-ink-500 hover:text-rose-600 underline">Keluar</button>
                </form>
            </div>
        </div>
        <nav class="border-t border-mist-200 bg-white overflow-x-auto" aria-label="Menu admin">
            <ul class="max-w-7xl mx-auto px-4 sm:px-6 flex gap-1 text-sm whitespace-nowrap">
                @foreach($nav as [$routeName, $label, $icon, $pattern])
                    <li>
                        <a href="{{ route($routeName) }}" class="inline-flex items-center gap-2 px-3 py-3 border-b-2 {{ request()->routeIs($pattern) ? 'border-gold-500 text-gold-800 font-semibold' : 'border-transparent text-ink-700 hover:text-gold-700' }}">
                            <i class="fa-solid {{ $icon }}" aria-hidden="true"></i> {{ $label }}
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 py-8">
        @include('partials.flash')
        @yield('content')
    </main>

    <script src="{{ asset('js/site.js') }}"></script>
    @stack('scripts')
</body>
</html>
