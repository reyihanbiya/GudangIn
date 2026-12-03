
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'GudangIn')</title>

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif

    @if (request()->routeIs('employee.penjualan.index'))
        <link rel="stylesheet" href="{{ asset('css/cashier.css') }}">
    @endif



    @if (request()->routeIs('employee.pembelian.*'))
        <link rel="stylesheet" href="{{ asset('css/purchase.css') }}">
    @endif

    @if (request()->routeIs('owner.jurnal.show', 'employee.jurnal.show'))
        <link rel="stylesheet" href="{{ asset('css/jurnal-detail.css') }}">
    @endif

    @if (request()->routeIs('employee.penjualan.index', 'employee.kalkulator.*', 'owner.kalkulator.*', 'owner.material-coefficients.*'))
        <link rel="stylesheet" href="{{ asset('css/material-calculator.css') }}">
        @livewireStyles
    @endif

    <style>
        .cashier-layout {
            transition: grid-template-columns .24s ease;
        }

        .cashier-layout.sidebar-collapsed {
            grid-template-columns: 72px minmax(0, 1fr);
        }

        .cashier-sidebar {
            overflow-x: hidden;
        }

        .cashier-sidebar-header {
            width: 100%;
            min-height: 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 6px;
            margin-bottom: 28px;
        }

        .cashier-sidebar .brand {
            min-width: 0;
            padding: 0 3px;
        }

        .cashier-nav a {
            transition: color .16s ease, background-color .16s ease, width .24s ease, font-size .2s ease, gap .24s ease, padding .24s ease;
        }

        .cashier-nav .cashier-nav-section-label {
            position: relative;
            margin: 10px 0 2px;
            padding: 7px 10px 7px 17px;
            border-radius: 6px;
            color: #69462e;
            background: #f2e7dc;
            font-size: 10px;
            font-weight: 800;
            line-height: 1.2;
            letter-spacing: .1em;
            text-transform: uppercase;
        }

        .cashier-nav .cashier-nav-section-label::before {
            position: absolute;
            top: 6px;
            bottom: 6px;
            left: 7px;
            width: 3px;
            content: "";
            border-radius: 2px;
            background: #8b5e3c;
        }

        .cashier-nav .cashier-nav-section-label:first-of-type {
            margin-top: 0;
        }

        .cashier-sidebar-toggle {
            width: 24px;
            height: 24px;
            flex: 0 0 24px;
            display: grid;
            place-items: center;
            padding: 0;
            border: 0;
            border-radius: 6px;
            color: #80634d;
            background: transparent;
            cursor: pointer;
        }

        .cashier-sidebar-toggle svg {
            width: 16px;
            height: 16px;
            transition: transform .24s ease;
        }

        .cashier-layout:not(.sidebar-collapsed) .cashier-sidebar-toggle svg {
            transform: rotate(180deg);
        }

        .cashier-layout.sidebar-collapsed .cashier-sidebar {
            align-items: center;
            padding-right: 7px;
            padding-left: 7px;
        }

        .cashier-layout.sidebar-collapsed .cashier-sidebar-header {
            justify-content: center;
            gap: 4px;
            margin-bottom: 24px;
        }

        .cashier-layout.sidebar-collapsed .cashier-sidebar .brand {
            flex: 0 0 auto;
            padding: 0;
        }

        .cashier-layout.sidebar-collapsed .cashier-sidebar .brand > span,
        .cashier-layout.sidebar-collapsed .cashier-nav-label,
        .cashier-layout.sidebar-collapsed .cashier-sidebar-user {
            display: none;
        }

        .cashier-layout.sidebar-collapsed .cashier-nav {
            width: 100%;
            align-items: center;
        }

        .cashier-layout.sidebar-collapsed .cashier-nav a {
            position: relative;
            width: 48px;
            justify-content: center;
            gap: 0;
            padding: 0;
            font-size: 0;
            transition: color .16s ease, background-color .16s ease, font-size .2s ease, gap .24s ease;
        }

        .cashier-layout.sidebar-collapsed .cashier-nav a .cashier-nav-icon {
            order: 0;
            margin-left: 0;
            font-size: 11px;
        }

        .cashier-layout.sidebar-collapsed .cashier-sidebar-toggle {
            width: 20px;
            height: 20px;
            flex-basis: 20px;
        }

        .cashier-layout.sidebar-collapsed .payment-notification-badge {
            position: absolute;
            top: -3px;
            right: -3px;
        }

        .cashier-layout.sidebar-collapsed .cashier-sidebar-bottom {
            width: 100%;
            align-items: center;
            padding-right: 0;
            padding-left: 0;
        }

        .cashier-layout.sidebar-collapsed .cashier-sidebar-bottom form {
            width: 100%;
        }

        .cashier-layout.sidebar-collapsed .cashier-logout {
            width: 100%;
            text-align: center;
        }

        @media (max-width: 800px) {
            .cashier-layout.sidebar-collapsed {
                grid-template-columns: 68px minmax(0, 1fr);
            }

            .cashier-layout:not(.sidebar-collapsed) {
                grid-template-columns: minmax(180px, 220px) minmax(0, 1fr);
            }

            .cashier-layout:not(.sidebar-collapsed) .cashier-sidebar {
                align-items: stretch;
                padding: 22px 14px 18px;
            }

            .cashier-layout:not(.sidebar-collapsed) .cashier-sidebar .brand {
                padding: 0 3px;
            }

            .cashier-layout:not(.sidebar-collapsed) .cashier-sidebar .brand > span,
            .cashier-layout:not(.sidebar-collapsed) .cashier-nav-label {
                display: block;
            }

            .cashier-layout:not(.sidebar-collapsed) .cashier-nav a,
            .cashier-layout:not(.sidebar-collapsed) .cashier-nav a.active {
                width: auto;
                justify-content: flex-start;
                gap: 12px;
                padding: 0 10px;
                font-size: 12px;
            }

            .cashier-layout:not(.sidebar-collapsed) .cashier-sidebar-user {
                display: block;
            }

            .cashier-layout:not(.sidebar-collapsed) .cashier-logout {
                width: auto;
                overflow: visible;
                font-size: 12px;
                text-align: left;
            }
        }

        @media (max-width: 480px) {
            .cashier-layout,
            .cashier-layout.sidebar-collapsed {
                grid-template-columns: 1fr;
            }

            .cashier-layout.sidebar-collapsed .cashier-sidebar {
                padding: 8px 10px;
            }

            .cashier-sidebar-header,
            .cashier-layout.sidebar-collapsed .cashier-sidebar-header {
                width: auto;
                flex: 0 0 auto;
                justify-content: flex-start;
                gap: 4px;
                margin: 0;
            }

            .cashier-layout.sidebar-collapsed .cashier-sidebar .brand > span {
                display: none;
            }

            .cashier-layout:not(.sidebar-collapsed) .cashier-sidebar .brand > span {
                display: inline;
            }

            .cashier-layout:not(.sidebar-collapsed) .cashier-sidebar {
                align-items: center;
                padding: 8px 10px;
            }

            .cashier-layout:not(.sidebar-collapsed) .cashier-sidebar .brand {
                padding: 0;
            }

            .cashier-layout:not(.sidebar-collapsed) .cashier-nav-label,
            .cashier-layout:not(.sidebar-collapsed) .cashier-sidebar-user {
                display: none;
            }

            .cashier-layout.sidebar-collapsed .cashier-nav a {
                width: 36px;
                min-height: 34px;
                flex: 0 0 36px;
            }

            .cashier-layout.sidebar-collapsed .cashier-nav {
                width: auto;
                min-width: 0;
                flex: 1;
            }

            .cashier-layout.sidebar-collapsed .cashier-nav a .cashier-nav-icon {
                width: 16px;
                height: 16px;
                flex-basis: 16px;
            }

            .cashier-layout:not(.sidebar-collapsed) .cashier-nav a {
                width: auto;
                min-height: 34px;
                flex: 0 0 auto;
                gap: 5px;
                padding: 0 7px;
                font-size: 10px;
                white-space: nowrap;
            }

            .cashier-layout:not(.sidebar-collapsed) .cashier-nav a .cashier-nav-icon {
                width: 16px;
                height: 16px;
                flex-basis: 16px;
            }

            .cashier-layout:not(.sidebar-collapsed) .cashier-logout {
                width: auto;
                overflow: hidden;
                font-size: 10px;
                text-align: center;
            }

            .cashier-layout.sidebar-collapsed .cashier-sidebar-bottom {
                width: auto;
                flex: 0 0 auto;
                margin: 0 0 0 auto;
                padding: 0;
                border: 0;
            }

            .cashier-layout.sidebar-collapsed .cashier-sidebar-bottom form,
            .cashier-layout.sidebar-collapsed .cashier-logout {
                width: auto;
            }
        }
    </style>
</head>

@php
    $isEmployee = auth()->guard('employee')->check();
    $isOwner = auth()->guard('owner')->check();
    $isCashier = request()->routeIs('employee.penjualan.index');
@endphp

<body class="{{ $isEmployee || $isOwner ? 'app-shell-body'.($isCashier ? '' : ' app-document-body') : '' }}">

    @if ($isEmployee || $isOwner)

        <main class="cashier-layout app-layout sidebar-collapsed">
            <aside class="cashier-sidebar" id="app-sidebar">

                <div class="cashier-sidebar-header">
                    <a class="brand" href="{{ $isEmployee ? route('employee.dashboard') : route('owner.dashboard') }}">
                        <img class="brand-mark" src="{{ asset('images/gudangin-mark.png') }}" alt="">
                        <span>Gudang<span class="brand-highlight">In</span></span>
                    </a>
                    <button
                        class="cashier-sidebar-toggle"
                        type="button"
                        aria-label="Buka sidebar"
                        aria-expanded="false"
                        aria-controls="app-sidebar"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m9 18 6-6-6-6"/>
                        </svg>
                    </button>
                </div>

                @if (! $isEmployee)
                    <p class="cashier-nav-label">Menu utama</p>
                @endif

                <nav class="cashier-nav" aria-label="Navigasi utama">

                    @if ($isEmployee)

                        <p class="cashier-nav-label cashier-nav-section-label">Harian</p>
                        <a class="{{ request()->routeIs('employee.dashboard') ? 'active' : '' }}" href="{{ route('employee.dashboard') }}">
                            <span class="cashier-nav-icon" aria-hidden="true">
                                <svg data-icon="dashboard" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3.5" y="3.5" width="7" height="7" rx="1"/>
                                    <rect x="13.5" y="3.5" width="7" height="7" rx="1"/>
                                    <rect x="3.5" y="13.5" width="7" height="7" rx="1"/>
                                    <rect x="13.5" y="13.5" width="7" height="7" rx="1"/>
                                </svg>
                            </span>
                            Dashboard
                        </a>

                        <p class="cashier-nav-label cashier-nav-section-label">Penjualan</p>
                        <a class="{{ request()->routeIs('employee.penjualan.index', 'employee.penjualan.create') ? 'active' : '' }}" href="{{ route('employee.penjualan.index') }}" @if ($isCashier) aria-current="page" @endif>
                            <span class="cashier-nav-icon" aria-hidden="true">
                                <svg data-icon="cashier" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="4" y="2.8" width="16" height="18.4" rx="2"/>
                                    <path d="M7.5 6.5h9M7.5 10.5h9"/>
                                    <circle cx="8" cy="14.5" r=".7"/>
                                    <circle cx="12" cy="14.5" r=".7"/>
                                    <circle cx="16" cy="14.5" r=".7"/>
                                    <circle cx="8" cy="18" r=".7"/>
                                    <circle cx="12" cy="18" r=".7"/>
                                    <circle cx="16" cy="18" r=".7"/>
                                </svg>
                            </span>
                            Kasir
                        </a>

                        <a class="{{ request()->routeIs('employee.payments.*') ? 'active' : '' }}" href="{{ route('employee.payments.index') }}">
                            <span class="cashier-nav-icon" aria-hidden="true">Rp</span>
                            Pemesanan Online
                            @if ($onlineOrderNotificationCount > 0)
                                <span class="status-badge dashboard-badge-warning payment-notification-badge" aria-label="{{ $onlineOrderNotificationCount }} pesanan online perlu perhatian">
                                    {{ $onlineOrderNotificationCount > 99 ? '99+' : $onlineOrderNotificationCount }}
                                </span>
                            @endif
                        </a>

                        <a class="{{ request()->routeIs('employee.pengiriman.*', 'employee.pelanggan.*') ? 'active' : '' }}" href="{{ route('employee.pengiriman.index') }}">
                            <span class="cashier-nav-icon" aria-hidden="true">
                                <svg data-icon="delivery" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M2.5 6h12v11h-12zM14.5 10h4l3 3v4h-7z"/>
                                    <circle cx="7" cy="18" r="2"/>
                                    <circle cx="18" cy="18" r="2"/>
                                    <path d="M4.5 9h5M2.5 12h7"/>
                                </svg>
                            </span>
                            Pengiriman
                        </a>

                        @if (mb_strtolower(trim((string) auth()->guard('employee')->user()->jabatan)) === 'kurir')
                            <a class="{{ request()->routeIs('employee.courier.*') ? 'active' : '' }}" href="{{ route('employee.courier.index') }}">
                                <span class="cashier-nav-icon" aria-hidden="true">⌖</span>
                                Halaman kurir
                            </a>
                        @endif

                        <p class="cashier-nav-label cashier-nav-section-label">Stok &amp; Pembelian</p>
                        <a class="{{ request()->routeIs('employee.persediaan.*') ? 'active' : '' }}" href="{{ route('employee.persediaan.index') }}">
                            <span class="cashier-nav-icon" aria-hidden="true">
                                <svg data-icon="inventory" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="m12 2.8 8.5 4.7v9L12 21.2l-8.5-4.7v-9L12 2.8Z"/>
                                    <path d="m3.8 7.7 8.2 4.6 8.2-4.6M12 12.3v8.4M8 5l8.4 4.7"/>
                                </svg>
                            </span>
                            Persediaan
                        </a>

                        <a class="{{ request()->routeIs('employee.pembelian.*') ? 'active' : '' }}" href="{{ route('employee.pembelian.index') }}">
                            <span class="cashier-nav-icon" aria-hidden="true">
                                <svg data-icon="purchases" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M5 8h14l1.2 12H3.8L5 8Z"/>
                                    <path d="M9 9V6a3 3 0 0 1 6 0v3"/>
                                </svg>
                            </span>
                            Pembelian
                        </a>

                        <a class="{{ request()->routeIs('employee.supplier.*') ? 'active' : '' }}" href="{{ route('employee.supplier.index') }}">
                            <span class="cashier-nav-icon" aria-hidden="true">
                                <svg data-icon="supplier" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M3 9 5 4h14l2 5M3 9h18M4 9v11h16V9M2.5 20h19"/>
                                    <path d="M8 20v-6h8v6M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/>
                                </svg>
                            </span>
                            Supplier
                        </a>

                        <p class="cashier-nav-label cashier-nav-section-label">Keuangan</p>
                        <a class="{{ request()->routeIs('employee.coa.*') ? 'active' : '' }}" href="{{ route('employee.coa.index') }}">
                            <span class="cashier-nav-icon" aria-hidden="true">
                                <svg data-icon="list-tree" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M8 6h13M8 12h13M8 18h13"/>
                                    <path d="M4 6h.01M4 12h.01M4 18h.01M4 6v12"/>
                                </svg>
                            </span>
                            Daftar Akun
                        </a>

                        <a class="{{ request()->routeIs('employee.jurnal.*') ? 'active' : '' }}" href="{{ route('employee.jurnal.index') }}">
                            <span class="cashier-nav-icon" aria-hidden="true">
                                <svg data-icon="notebook-pen" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M5 3.5h11.5A2.5 2.5 0 0 1 19 6v5"/>
                                    <path d="M5 3.5v17h9M8 8h7M8 12h5"/>
                                    <path d="m15 16 5-5 2 2-5 5-3 1z"/>
                                </svg>
                            </span>
                            Jurnal Umum
                        </a>

                        <p class="cashier-nav-label cashier-nav-section-label">Catatan</p>
                        <a class="{{ request()->routeIs('employee.penjualan.history', 'employee.penjualan.show') ? 'active' : '' }}" href="{{ route('employee.penjualan.history') }}">
                            <span class="cashier-nav-icon" aria-hidden="true">
                                <svg data-icon="receipt" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M6 3.5h12v17l-3-1.8-3 1.8-3-1.8-3 1.8v-17Z"/>
                                    <path d="M9 8h6M9 12h6M9 16h3"/>
                                </svg>
                            </span>
                            Riwayat Transaksi
                        </a>

                    @else

                        <a class="{{ request()->routeIs('owner.dashboard') ? 'active' : '' }}" href="{{ route('owner.dashboard') }}">
                            <span class="cashier-nav-icon" aria-hidden="true">
                                <svg data-icon="dashboard" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="3.5" y="3.5" width="7" height="7" rx="1"/>
                                    <rect x="13.5" y="3.5" width="7" height="7" rx="1"/>
                                    <rect x="3.5" y="13.5" width="7" height="7" rx="1"/>
                                    <rect x="13.5" y="13.5" width="7" height="7" rx="1"/>
                                </svg>
                            </span>
                            Ringkasan
                        </a>

                        <a class="{{ request()->routeIs('owner.accounts.*') ? 'active' : '' }}" href="{{ route('owner.accounts.index') }}">
                            <span class="cashier-nav-icon" aria-hidden="true">
                                <svg data-icon="accounts" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="12" cy="8" r="3.5"/>
                                    <path d="M5 20a7 7 0 0 1 14 0"/>
                                </svg>
                            </span>
                            Akun Owner
                        </a>

                        <a class="{{ request()->routeIs('owner.coa.*') ? 'active' : '' }}" href="{{ route('owner.coa.index') }}">
                            <span class="cashier-nav-icon" aria-hidden="true">COA</span>
                            Daftar Akun
                        </a>

                        <a class="{{ request()->routeIs('owner.jurnal.*') ? 'active' : '' }}" href="{{ route('owner.jurnal.index') }}">
                            <span class="cashier-nav-icon" aria-hidden="true">JU</span>
                            Jurnal Umum
                        </a>

                        <a class="{{ request()->routeIs('owner.payments.*') ? 'active' : '' }}" href="{{ route('owner.payments.index') }}">
                            <span class="cashier-nav-icon" aria-hidden="true">Rp</span>
                            Pemesanan online
                            @if ($onlineOrderNotificationCount > 0)
                                <span class="status-badge dashboard-badge-warning payment-notification-badge" aria-label="{{ $onlineOrderNotificationCount }} pesanan online perlu perhatian">
                                    {{ $onlineOrderNotificationCount > 99 ? '99+' : $onlineOrderNotificationCount }}
                                </span>
                            @endif
                        </a>

                        <a class="{{ request()->routeIs('owner.reports.sales') ? 'active' : '' }}" href="{{ route('owner.reports.sales') }}">
                            <span class="cashier-nav-icon" aria-hidden="true">
                                <svg data-icon="receipt" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M6 3.5h12v17l-3-1.8-3 1.8-3-1.8-3 1.8v-17Z"/>
                                    <path d="M9 8h6M9 12h6M9 16h3"/>
                                </svg>
                            </span>
                            Laporan penjualan
                        </a>

                        <a class="{{ request()->routeIs('owner.reports.purchases') ? 'active' : '' }}" href="{{ route('owner.reports.purchases') }}">
                            <span class="cashier-nav-icon" aria-hidden="true">
                                <svg data-icon="purchases" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M5 8h14l1.2 12H3.8L5 8Z"/>
                                    <path d="M9 9V6a3 3 0 0 1 6 0v3"/>
                                </svg>
                            </span>
                            Laporan pembelian
                        </a>

                        <a class="{{ request()->routeIs('owner.material-coefficients.*') ? 'active' : '' }}" href="{{ route('owner.material-coefficients.index') }}">
                            <span class="cashier-nav-icon" aria-hidden="true">
                                <svg data-icon="inventory" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M4 5h16M4 10h16M4 15h16M4 20h16"/>
                                    <circle cx="8" cy="5" r="1"/>
                                    <circle cx="15" cy="10" r="1"/>
                                </svg>
                            </span>
                            Pengaturan material
                        </a>

                    @endif

                </nav>

                <div class="cashier-sidebar-bottom">
                    <span class="cashier-sidebar-user">
                        {{ $isEmployee ? auth()->guard('employee')->user()->nama_pegawai : auth()->guard('owner')->user()->nama_owner }}
                        <small>{{ $isEmployee ? 'Pegawai' : 'Owner' }}</small>
                    </span>

                    <form method="POST" action="{{ $isEmployee ? route('employee.logout') : route('owner.logout') }}">
                        @csrf
                        <button class="cashier-logout" type="submit">Keluar</button>
                    </form>
                </div>

            </aside>

            <section class="cashier-workspace app-workspace">

                <header class="cashier-topbar">
                    <div>
                        <h1>{{ $isCashier ? 'Kasir' : ($isEmployee ? 'Operasional toko' : 'Pemantauan toko') }}</h1>
                        <p>{{ $isCashier ? 'Catat transaksi penjualan dengan cepat dan mudah.' : 'GudangIn · Kelola aktivitas toko dengan rapi.' }}</p>
                    </div>

                    <div class="cashier-topbar-meta">
                        <span>{{ now()->translatedFormat('d F Y') }}</span>

                        <span class="cashier-employee">
                            {{ $isEmployee ? auth()->guard('employee')->user()->nama_pegawai : auth()->guard('owner')->user()->nama_owner }}
                            <small>{{ $isEmployee ? 'Pegawai' : 'Owner' }}</small>
                        </span>
                    </div>
                </header>

                @if ($isCashier)
                    @yield('content')
                @else
                    <main class="page-shell app-page-shell">
                        @yield('content')
                        <footer class="footer">GudangIn <span>Kelola stok, tumbuh bersama.</span></footer>
                    </main>
                @endif

            </section>
        </main>

    @else

        <main class="page-shell">
            <header class="topbar">
                <a class="brand" href="{{ route('home') }}">
                    <img class="brand-mark" src="{{ asset('images/gudangin-mark.png') }}" alt="">
                    <span>Gudang<span class="brand-highlight">In</span></span>
                </a>

                @include('partials.session-actions')
            </header>

            @yield('content')

            <footer class="footer">GudangIn <span>Kelola stok, tumbuh bersama.</span></footer>
        </main>

    @endif

    @if (request()->routeIs('employee.penjualan.index', 'employee.kalkulator.*', 'owner.kalkulator.*', 'owner.material-coefficients.*'))
        @livewireScripts
    @endif

    <script>
        document.querySelectorAll('.cashier-layout').forEach((layout) => {
            const toggle = layout.querySelector('.cashier-sidebar-toggle');
            const sidebarStateKey = 'gudangin-sidebar-state';

            if (!toggle) {
                return;
            }

            const expanded = window.localStorage.getItem(sidebarStateKey) === 'expanded';
            layout.classList.toggle('sidebar-collapsed', !expanded);
            toggle.setAttribute('aria-expanded', String(expanded));
            toggle.setAttribute('aria-label', expanded ? 'Tutup sidebar' : 'Buka sidebar');

            layout.querySelectorAll('.cashier-nav a').forEach((link) => {
                const label = Array.from(link.childNodes)
                    .filter((node) => node.nodeType === Node.TEXT_NODE)
                    .map((node) => node.textContent.trim())
                    .filter(Boolean)
                    .join(' ');

                if (label) {
                    link.title = label;
                }
            });

            toggle.addEventListener('click', () => {
                const collapsed = layout.classList.toggle('sidebar-collapsed');
                toggle.setAttribute('aria-expanded', String(!collapsed));
                toggle.setAttribute('aria-label', collapsed ? 'Buka sidebar' : 'Tutup sidebar');
                window.localStorage.setItem(sidebarStateKey, collapsed ? 'collapsed' : 'expanded');
            });
        });
    </script>

    @stack('scripts')

</body>
</html>
