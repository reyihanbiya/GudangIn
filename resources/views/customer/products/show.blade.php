@extends('customer.layouts.app')

@section('title', $product->nama_barang)

@section('content')

<section class="detail-section">

    <a class="back-link"
       href="{{ route('customer.explore') }}">
        ← Kembali ke katalog
    </a>


    <div class="detail-card">


        {{-- PRODUCT ICON AREA --}}
        <div class="detail-visual">

            @include('customer.partials.product-symbol', [
                'name' => $product->nama_barang,
                'category' => $product->kategori_barang,
                'class' => 'product-symbol detail-symbol',
            ])

            <span>GUDANGIN MATERIAL</span>

        </div>


        {{-- PRODUCT INFO --}}
        <div class="detail-copy">

            <span class="eyebrow">
                {{ $product->kategori_barang ?: 'MATERIAL BANGUNAN' }}
            </span>

            <h1>{{ $product->nama_barang }}</h1>


            {{-- PRICE --}}
            <div class="detail-price">
                {{ $product->harga_jual_format }}

                <small>
                    / {{ $product->satuan ?: 'unit' }}
                </small>
            </div>


            {{-- STOCK --}}
            <div class="stock-status {{ (float) $product->stok > 0 ? 'available' : 'unavailable' }}">

                {{ (float) $product->stok > 0
                    ? 'Stok tersedia: '.$product->stok_dengan_satuan
                    : 'Stok sedang habis'
                }}

            </div>


            {{-- PRODUCT FACTS --}}
            <div class="detail-facts">

                <div>
                    <span>Kategori</span>
                    <strong>
                        {{ $product->kategori_barang ?: 'Material bangunan' }}
                    </strong>
                </div>

                <div>
                    <span>Satuan</span>
                    <strong>
                        {{ $product->satuan ?: 'unit' }}
                    </strong>
                </div>

                <div>
                    <span>Kode barang</span>
                    <strong>
                        {{ $product->id_persediaan }}
                    </strong>
                </div>

            </div>


            <p class="detail-note">
                Informasi harga dan ketersediaan mengikuti data persediaan GudangIn.
            </p>


            {{-- ALERT --}}
            @if(session('error'))
                <div class="customer-alert error">
                    {{ session('error') }}
                </div>
            @endif


            {{-- ADD TO CART --}}
            @if((float) $product->stok > 0)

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


                    <label for="jumlah">
                        Jumlah pembelian
                    </label>

                    <input
                        type="number"
                        id="jumlah"
                        name="jumlah"
                        value="1"
                        min="0.001"
                        max="{{ $product->stok }}"
                        step="0.001"
                        required
                    >


                    <button class="hero-button" type="submit">
                        Tambahkan ke Keranjang
                        <span>+</span>
                    </button>

                </form>

            @else

                <button class="hero-button" type="button" disabled>
                    Stok Habis
                </button>

            @endif

        </div>

    </div>

</section>

@endsection