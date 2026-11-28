
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#F6F0EB">

    <title>@yield('title', 'GudangIn') - GudangIn</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@600;700;800&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="{{ asset('css/customer.css') }}">

    @stack('styles')
</head>
<body>

<div class="phone-shell">

    {{-- HEADER --}}
    <header class="customer-header {{ request()->routeIs('customer.cart.index') ? 'customer-header-cart' : '' }}">
        @if (request()->routeIs('customer.cart.index'))
            <div class="customer-cart-heading">
                <a href="{{ route('customer.explore') }}" aria-label="Kembali ke katalog">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m15 18-6-6 6-6"/>
                    </svg>
                </a>
                <strong>
                    Keranjang
                    @if (isset($items) && count($items) > 0)
                        ({{ count($items) }})
                    @endif
                </strong>
            </div>
        @else
            <div class="customer-header-top {{ request('mode') === 'jelajahi' || request()->filled('kategori') || request()->filled('q') ? 'customer-header-top-compact' : '' }}">
                <a class="brand" href="{{ route('customer.products.index') }}">
                    <img class="brand-logo" src="{{ asset('images/gudangin-logo.png') }}" alt="GudangIn">
                </a>
                <a class="header-notification" href="{{ route('customer.tracking.index') }}" aria-label="Lacak pesanan">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/>
                        <path d="M10 21h4"/>
                    </svg>
                </a>
            </div>

            @if (request('mode') !== 'jelajahi' && !request()->filled('kategori') && !request()->filled('q'))
                <form class="header-search" action="{{ route('customer.products.index') }}" method="GET">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="10.8" cy="10.8" r="6.8"/>
                        <path d="m16 16 5 5"/>
                    </svg>
                    <input
                        type="search"
                        name="q"
                        value="{{ request('q') }}"
                        placeholder="Cari material bangunan..."
                        aria-label="Cari produk"
                    >
                    <button type="submit">Cari</button>
                </form>
            @endif
        @endif
    </header>

    {{-- PAGE CONTENT --}}
    <main class="customer-main">
        @yield('content')
    </main>

    {{-- CART COUNT --}}
    @php
        $cartItems = session('customer_cart', []);
        $cartCount = is_array($cartItems) ? count($cartItems) : 0;
    @endphp

    {{-- BOTTOM NAVIGATION --}}
    <nav class="customer-bottom-nav" aria-label="Navigasi pelanggan">

        {{-- BERANDA --}}
        <a
            href="{{ route('customer.products.index') }}"
            class="{{ request()->routeIs('customer.products.index') && request('mode') !== 'jelajahi' && !request()->query('kategori') && !request()->query('q') ? 'active' : '' }}"
        >
            <svg class="nav-icon" viewBox="0 0 24 24"
                 fill="none" stroke="currentColor"
                 stroke-width="1.8" stroke-linecap="round"
                 stroke-linejoin="round">
                <path d="m3 10 9-7 9 7"/>
                <path d="M5 9v11h14V9"/>
                <path d="M9 20v-6h6v6"/>
            </svg>
            <small>Beranda</small>
        </a>

        {{-- JELAJAHI --}}
        <a
            href="{{ route('customer.products.index', ['mode' => 'jelajahi']) }}#product-categories"
            class="{{ request('mode') === 'jelajahi' || request()->query('kategori') || request()->query('q') ? 'active' : '' }}"
        >
            <svg class="nav-icon" viewBox="0 0 24 24"
                 fill="none" stroke="currentColor"
                 stroke-width="1.8" stroke-linecap="round"
                 stroke-linejoin="round">
                <circle cx="10.8" cy="10.8" r="6.8"/>
                <path d="m16 16 5 5"/>
            </svg>
            <small>Jelajahi</small>
        </a>

        {{-- KERANJANG --}}
        <a
            href="{{ route('customer.cart.index') }}"
            class="{{ request()->routeIs('customer.cart.*') ? 'active' : '' }}"
        >
            <span class="nav-icon-wrap">
                <svg class="nav-icon" viewBox="0 0 24 24"
                     fill="none" stroke="currentColor"
                     stroke-width="1.8" stroke-linecap="round"
                     stroke-linejoin="round">
                    <path d="M3 3h2l2.4 12.2a2 2 0 0 0 2 1.6h8.8a2 2 0 0 0 2-1.6L22 7H6"/>
                    <circle cx="9" cy="20" r="1"/>
                    <circle cx="18" cy="20" r="1"/>
                </svg>

                @if($cartCount > 0)
                    <b class="nav-badge">{{ $cartCount }}</b>
                @endif
            </span>
            <small>Keranjang</small>
        </a>

        {{-- PESANAN --}}
        <a
            href="{{ route('customer.orders.index') }}"
            class="{{ request()->routeIs('customer.tracking.*', 'customer.orders.*') ? 'active' : '' }}"
        >
            <svg class="nav-icon" viewBox="0 0 24 24"
                 fill="none" stroke="currentColor"
                 stroke-width="1.8" stroke-linecap="round"
                 stroke-linejoin="round">
                <rect x="5" y="3" width="14" height="18" rx="2"/>
                <path d="M8 7h8M8 11h8M8 15h5"/>
            </svg>
            <small>Pesanan</small>
        </a>

    </nav>

</div>

@stack('scripts')

</body>
</html>
