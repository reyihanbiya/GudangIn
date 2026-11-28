@extends('customer.layouts.app')

@section('title', 'Keranjang Belanja')

@section('content')
<section class="cart-section {{ count($items) === 0 ? 'cart-section-empty' : '' }}">
    @if (session('success'))
        <div class="customer-alert success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="customer-alert error">{{ session('error') }}</div>
    @endif

    @if (count($items) > 0)
        <div class="cart-list">
            @foreach ($items as $item)
                <article class="cart-item">
                    <div class="cart-product-symbol">
                        @include('customer.partials.product-symbol', [
                            'name' => $item['product']->nama_barang,
                            'category' => $item['product']->kategori_barang,
                        ])
                    </div>

                    <div class="cart-product-info">
                        <span class="product-unit">{{ $item['product']->kategori_barang ?: 'Material bangunan' }}</span>
                        <h3>{{ $item['product']->nama_barang }}</h3>
                        <p class="cart-product-code">Kode: {{ $item['product']->id_persediaan }}</p>
                        <strong class="cart-item-price">
                            {{ $item['product']->harga_jual_format }} / {{ $item['product']->satuan ?: 'unit' }}
                        </strong>

                        <div class="cart-item-controls">
                            <form
                                action="{{ route('customer.cart.update', $item['product']->id_persediaan) }}"
                                method="POST"
                                class="cart-quantity-form"
                                aria-label="Ubah jumlah {{ $item['product']->nama_barang }}"
                            >
                                @csrf
                                @method('PATCH')
                                <button
                                    type="submit"
                                    name="step"
                                    value="-1"
                                    aria-label="Kurangi jumlah"
                                    @disabled($item['quantity'] <= 0.001)
                                >−</button>
                                <input
                                    type="number"
                                    name="jumlah"
                                    value="{{ $item['quantity'] }}"
                                    min="0.001"
                                    max="{{ $item['product']->stok }}"
                                    step="0.001"
                                    aria-label="Jumlah {{ $item['product']->nama_barang }}"
                                >
                                <button
                                    type="submit"
                                    name="step"
                                    value="1"
                                    aria-label="Tambah jumlah"
                                    @disabled($item['quantity'] >= (float) $item['product']->stok)
                                >+</button>
                            </form>

                            <strong class="cart-item-total">
                                Rp{{ number_format($item['subtotal'], 0, ',', '.') }}
                            </strong>
                        </div>
                        <small class="cart-stock">Stok tersedia: {{ $item['product']->stok_dengan_satuan }}</small>
                    </div>

                    <form
                        action="{{ route('customer.cart.remove', $item['product']->id_persediaan) }}"
                        method="POST"
                    >
                        @csrf
                        @method('DELETE')
                        <button class="cart-remove" type="submit" aria-label="Hapus {{ $item['product']->nama_barang }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M4 7h16M10 11v6M14 11v6M5 7l1 14h12l1-14M9 7V4h6v3"/>
                            </svg>
                        </button>
                    </form>
                </article>
            @endforeach
        </div>

        <section class="cart-summary" aria-label="Ringkasan belanja">
            <h3>Ringkasan Belanja</h3>
            <div class="cart-total">
                <span>Total belanja</span>
                <strong>Rp{{ number_format($total, 0, ',', '.') }}</strong>
            </div>
            <p>Ongkos kirim dihitung saat checkout jika memilih pengiriman.</p>
            <a class="hero-button" href="{{ route('customer.checkout') }}">
                Checkout <span aria-hidden="true">→</span>
            </a>
        </section>

        <form action="{{ route('customer.cart.clear') }}" method="POST" class="cart-clear-form">
            @csrf
            @method('DELETE')
            <button type="submit">Kosongkan keranjang</button>
        </form>
    @else
        <div class="empty-cart">
            <svg class="empty-cart-illustration" viewBox="0 0 120 108" fill="none" aria-hidden="true">
                <path d="M12 17h12l9 55h55l13-38H29" stroke="currentColor" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M36 42h56M39 55h49M41 68h42M49 40v30M64 40v30M79 40v30" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
                <circle cx="45" cy="84" r="5" fill="currentColor"/>
                <circle cx="82" cy="84" r="5" fill="currentColor"/>
                <path d="m92 12 2.5 6.5L101 21l-6.5 2.5L92 30l-2.5-6.5L83 21l6.5-2.5L92 12ZM108 31l1.5 4 4 1.5-4 1.5-1.5 4-1.5-4-4-1.5 4-1.5 1.5-4Z" fill="#C58D62"/>
            </svg>
            <h2>Keranjang masih kosong</h2>
            <p>Yuk, cari material bangunan yang kamu butuhkan.</p>
            <a class="hero-button" href="{{ route('customer.products.index', ['mode' => 'jelajahi']) }}">
                Lihat Katalog Produk <span aria-hidden="true">→</span>
            </a>
        </div>
    @endif
</section>
@endsection
