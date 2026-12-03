@extends('customer.layouts.app')

@section('title', request('mode') === 'jelajahi' || request()->filled('kategori') || request()->filled('q')
    ? 'Jelajahi Material'
    : 'Beranda')

@section('content')
@php
    $isExplore = request('mode') === 'jelajahi' || $category !== '' || $search !== '';
    $categoryIcons = [
        'alat' => '🛠️',
        'material' => '🪨',
        'paku' => '📌',
        'semen' => '🪣',
        'bata' => '🧱',
        'pasir' => '🏜️',
        'besi' => '🔩',
        'cat' => '🎨',
        'keramik' => '🟫',
        'batu' => '🪨',
        'kayu' => '🪵',
        'pipa' => '🛠️',
    ];
    $getCategoryIcon = function ($name) use ($categoryIcons) {
        $name = mb_strtolower($name);
        foreach ($categoryIcons as $keyword => $icon) {
            if (str_contains($name, $keyword)) {
                return $icon;
            }
        }

        return '🧱';
    };
@endphp

@if (!$isExplore)
    <section class="catalog-hero">
        <div class="hero-copy">
            <span class="eyebrow"><i></i> GUDANGIN BUILDING MATERIALS</span>
            <h1>Material pilihan<br><em>untuk proyekmu.</em></h1>
            <p>Temukan bahan bangunan berkualitas untuk kebutuhan proyekmu.</p>
        </div>
        <div class="hero-art" aria-hidden="true">
            <div class="material-block block-one">MATERIAL<br><b>BUILD</b></div>
            <div class="material-block block-two">GUDANG<br><b>IN</b></div>
            <div class="material-bar"></div>
        </div>
    </section>

    <a class="catalog-calculator-card" href="{{ route('customer.calculator') }}">
        <span class="catalog-calculator-icon" aria-hidden="true">⌁</span>
        <span class="catalog-calculator-copy">
            <strong>Hitung kebutuhan proyek</strong>
            <small>Perkirakan material sebelum belanja</small>
        </span>
        <span class="catalog-calculator-action">Mulai hitung <b aria-hidden="true">→</b></span>
    </a>

    <section class="catalog-section bestseller-section" id="bestsellers">
        <div class="section-heading">
            <div>
                <span class="eyebrow">REKOMENDASI UNTUKMU</span>
                <h2>Barang terlaris.</h2>
                <p>Produk yang paling banyak dibeli dan masih tersedia.</p>
            </div>
        </div>

        @if ($bestsellerProducts->isNotEmpty())
            <div class="bestseller-panel">
                <div
                    class="bestseller-donut"
                    role="img"
                    aria-label="Diagram donat porsi barang terlaris berdasarkan jumlah terjual"
                    style="background: conic-gradient({{ $donutGradient }})"
                >
                    <div class="bestseller-donut-center">
                        <strong>{{ $bestsellerProducts->count() }}</strong>
                        <span>produk populer</span>
                    </div>
                </div>

                <div class="bestseller-list">
                    @foreach ($bestsellerProducts as $product)
                        <a
                            class="bestseller-item"
                            href="{{ route('customer.products.show', ['id_persediaan' => $product->id_persediaan]) }}"
                        >
                            <span class="bestseller-color" style="background: {{ $product->chart_color }}"></span>
                            <span class="bestseller-name">
                                <strong>{{ $product->nama_barang }}</strong>
                                <small>{{ \App\Support\QuantityFormatter::format($product->sold_quantity) }} {{ $product->satuan }} terjual</small>
                            </span>
                            <b>{{ number_format($product->sold_percentage, 0) }}%</b>
                        </a>
                    @endforeach
                </div>
            </div>
            <p class="bestseller-caption">
                Diagram menunjukkan perbandingan jumlah terjual dari {{ $bestsellerProducts->count() }} material teratas.
            </p>
        @else
            <div class="bestseller-empty">
                <span aria-hidden="true">◉</span>
                <strong>Rekomendasi segera hadir</strong>
                <p>Barang terlaris akan tampil setelah ada transaksi penjualan.</p>
            </div>
        @endif
    </section>
@else
    <section class="catalog-section explore-section" id="product-list">
        <div class="section-heading" id="product-categories">
            <div>
                <span class="eyebrow">JELAJAHI MATERIAL</span>
                <h2>{{ $category !== '' ? $category : ($search !== '' ? 'Hasil pencarian.' : 'Cari produk.') }}</h2>
                <p>{{ $products->total() }} produk tersedia</p>
            </div>
        </div>

        <div class="category-chips">
            <a
                class="category-chip {{ $category === '' ? 'active' : '' }}"
                href="{{ route('customer.products.index', array_filter(['mode' => 'jelajahi', 'q' => $search, 'sort' => $sort])) }}"
            >
                <span class="category-icon">🏗️</span><span>Semua</span>
            </a>
            @foreach ($categories as $item)
                <a
                    class="category-chip {{ $category === $item ? 'active' : '' }}"
                    href="{{ route('customer.products.index', array_filter(['mode' => 'jelajahi', 'q' => $search, 'kategori' => $item, 'sort' => $sort])) }}"
                >
                    <span class="category-icon">{{ $getCategoryIcon($item) }}</span>
                    <span>{{ $item }}</span>
                </a>
            @endforeach
        </div>

        <a class="explore-calculator-link" href="{{ route('customer.calculator') }}">
            <span class="explore-calculator-icon" aria-hidden="true">⌁</span>
            <span>Butuh hitung kebutuhan proyek?</span>
            <strong>Mulai hitung <b aria-hidden="true">→</b></strong>
        </a>

        <div class="catalog-toolbar">
            <form method="GET" action="{{ route('customer.products.index') }}" class="explore-search">
                <input type="hidden" name="mode" value="jelajahi">
                @if ($category !== '')
                    <input type="hidden" name="kategori" value="{{ $category }}">
                @endif
                <label class="filter-search">
                    <span aria-hidden="true">⌕</span>
                    <input
                        type="search"
                        name="q"
                        value="{{ $search }}"
                        placeholder="Cari nama material..."
                        aria-label="Cari produk"
                    >
                    <button type="submit">Cari</button>
                </label>
            </form>

        </div>

        @if ($products->count() > 0)
            <div class="product-grid">
                @foreach ($products as $product)
                    <article class="product-card">
                        <div class="product-info">
                            <span class="product-unit">{{ $product->kategori_barang ?: 'Material bangunan' }}</span>
                            <h3>
                                <a href="{{ route('customer.products.show', ['id_persediaan' => $product->id_persediaan]) }}">
                                    {{ $product->nama_barang }}
                                </a>
                            </h3>
                            <p class="product-code">Kode: {{ $product->id_persediaan }}</p>
                            <strong class="product-price">
                                {{ $product->harga_jual_format }} / {{ $product->satuan ?: 'unit' }}
                            </strong>
                            <small class="product-stock">Stok: {{ $product->stok_dengan_satuan }}</small>
                        </div>
                        <a
                            class="add-product"
                            href="{{ route('customer.products.show', ['id_persediaan' => $product->id_persediaan]) }}"
                            aria-label="Lihat detail {{ $product->nama_barang }}"
                        >+</a>
                    </article>
                @endforeach
            </div>

            {{ $products->onEachSide(1)->links('customer.partials.pagination') }}
        @else
            <div class="empty-products">
                <span>⌕</span>
                <h3>Material belum ditemukan</h3>
                <p>Coba kata pencarian atau kategori lainnya.</p>
                <a href="{{ route('customer.products.index', ['mode' => 'jelajahi']) }}">Lihat semua material</a>
            </div>
        @endif
    </section>
@endif
@endsection
