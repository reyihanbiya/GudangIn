@extends('layouts.app')

@section('title', 'Beranda | GudangIn')

@section('content')
    <section class="hero portal-hero">
        <div class="hero-copy portal-copy">
            <p class="eyebrow">Selamat datang di GudangIn</p>
            <h1>Belanja material atau<br><span>layani transaksi.</span></h1>
            <p class="lead">Pilih layanan yang ingin Anda buka. Pesan kebutuhan bangunan sebagai pelanggan atau lanjutkan transaksi melalui kasir.</p>
        </div>

        <div class="portal-options" aria-label="Pilih layanan">
            <a class="portal-option portal-option-customer" href="{{ route('customer.products.index') }}">
                <span class="portal-option-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 9.5 12 3l9 6.5"/>
                        <path d="M5 8.5V21h14V8.5M9 21v-7h6v7"/>
                    </svg>
                </span>
                <span class="portal-option-kicker">Untuk pelanggan</span>
                <strong>Pesan di OrderGudangIn</strong>
                <span class="portal-option-description">Jelajahi material, masukkan ke keranjang, dan buat pesanan dengan mudah.</span>
                <span class="portal-option-link">Buka katalog <span aria-hidden="true">→</span></span>
            </a>

            <a class="portal-option portal-option-cashier" href="{{ route('employee.penjualan.index') }}">
                <span class="portal-option-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="5" width="18" height="15" rx="2"/>
                        <path d="M7 9h10M7 13h3M7 16h6M16 13h1"/>
                    </svg>
                </span>
                <span class="portal-option-kicker">Untuk pegawai toko</span>
                <strong>Masuk ke Kasir</strong>
                <span class="portal-option-description">Catat transaksi penjualan dan kelola pesanan langsung dari toko.</span>
                <span class="portal-option-link">Buka kasir <span aria-hidden="true">→</span></span>
            </a>
        </div>
    </section>

    <section class="portal-access" aria-label="Akses pengelolaan toko">
        <p>Butuh akses pengelolaan toko?</p>
        <a href="{{ route('login') }}">Masuk sebagai Pegawai</a>
        <span aria-hidden="true">·</span>
        <a href="{{ route('owner.login') }}">Masuk sebagai Owner</a>
        @if ($setupAvailable)
            <span aria-hidden="true">·</span>
            <a href="{{ route('setup') }}">Buat akun awal</a>
        @else
            <span aria-hidden="true">·</span>
            <a href="{{ route('register') }}">Buat akun baru</a>
        @endif
    </section>
@endsection
