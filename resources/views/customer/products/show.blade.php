@extends('customer.layouts.app')

@section('title', $product->nama_barang)

@section('content')
@php
    $showCementPhoto = str_contains(
        mb_strtolower(($product->kategori_barang ?? '').' '.$product->nama_barang),
        'semen'
    );
@endphp

<section class="detail-section">

    <a class="back-link catalog-back-button" href="{{ route('customer.explore') }}">
        <span aria-hidden="true">←</span>
        Kembali ke katalog
    </a>

    <div class="detail-card">
        <div class="detail-visual {{ $showCementPhoto ? 'detail-visual-photo' : '' }}">
            @if ($showCementPhoto)
                <img
                    class="detail-product-photo"
                    src="{{ asset('images/cement-bags.png') }}"
                    alt="Foto tumpukan karung semen"
                    fetchpriority="high"
                >
            @else
                @include('customer.partials.product-symbol', [
                    'name' => $product->nama_barang,
                    'category' => $product->kategori_barang,
                    'class' => 'product-symbol detail-symbol',
                ])
                <span>GUDANGIN MATERIAL</span>
            @endif
        </div>

        <div class="detail-copy">
            <span class="eyebrow">{{ $product->kategori_barang ?: 'MATERIAL BANGUNAN' }}</span>
            <h1>{{ $product->nama_barang }}</h1>

            <div class="detail-price">
                {{ $product->harga_jual_format }}
                <small>/ {{ $product->satuan ?: 'unit' }}</small>
            </div>

            <div class="stock-status detail-stock-status {{ (float) $product->stok > 0 ? 'available' : 'unavailable' }}">
                {{ (float) $product->stok > 0
                    ? 'Stok tersedia: '.$product->stok_dengan_satuan
                    : 'Stok sedang habis'
                }}
            </div>

            <div class="detail-facts">
                <div class="detail-fact">
                    <span>Kategori</span>
                    <strong>{{ $product->kategori_barang ?: 'Material bangunan' }}</strong>
                </div>
                <div class="detail-fact">
                    <span>Satuan</span>
                    <strong>{{ $product->satuan ?: 'unit' }}</strong>
                </div>
                <div class="detail-fact">
                    <span>Kode barang</span>
                    <strong>{{ $product->id_persediaan }}</strong>
                </div>
            </div>

            <p class="detail-note">
                Informasi harga dan ketersediaan mengikuti data persediaan GudangIn.
            </p>

            @if (session('error'))
                <div class="customer-alert error">
                    {{ session('error') }}
                </div>
            @endif
            @if ($errors->any() && ! $errors->has('jumlah'))
                <div class="customer-alert error">{{ $errors->first() }}</div>
            @endif

            @if ((float) $product->stok > 0)
                <form
                    action="{{ route('customer.cart.store') }}"
                    method="POST"
                    class="add-cart-form"
                >
                    @csrf
                    <input
                        type="hidden"
                        name="id_persediaan"
                        value="{{ $product->id_persediaan }}"
                    >
                    <label for="jumlah">Jumlah pembelian</label>
                    <div class="detail-purchase-controls">
                        <input
                            type="number"
                            id="jumlah"
                            name="jumlah"
                            value="{{ old('jumlah', 1) }}"
                            min="0.001"
                            max="{{ $product->stok }}"
                            step="0.001"
                            required
                        >
                        <button class="hero-button" type="submit">
                            Tambahkan ke Keranjang
                            <span aria-hidden="true">+</span>
                        </button>
                    </div>
                    <small class="customer-validation-error" data-quantity-error>{{ $errors->first('jumlah') }}</small>
                </form>
            @else
                <button class="hero-button detail-out-of-stock" type="button" disabled>
                    Stok Habis
                </button>
            @endif
        </div>
    </div>

</section>

@endsection

@push('scripts')
    <script>
        (() => {
            const form = document.querySelector('.add-cart-form');
            if (!form) return;
            const quantity = form.querySelector('[name="jumlah"]');
            const error = form.querySelector('[data-quantity-error]');
            form.setAttribute('novalidate', '');
            const validateQuantity = () => {
                const rawValue = quantity.value.trim();
                const amount = Number(rawValue);
                const max = Number(quantity.max);
                error.textContent = !rawValue
                    ? 'Wajib diisi!'
                    : (!Number.isFinite(amount) || amount <= 0 || amount > max)
                        ? 'Stok tidak mencukupi'
                        : '';
                return error.textContent === '';
            };

            form.addEventListener('submit', (event) => {
                if (!validateQuantity()) event.preventDefault();
            });
            quantity.addEventListener('input', validateQuantity);
        })();
    </script>
@endpush
