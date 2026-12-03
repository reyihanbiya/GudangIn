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
    @if ($errors->any() && ! $errors->has('jumlah'))
        <div class="customer-alert error">{{ $errors->first() }}</div>
    @endif

    @if (count($items) > 0)
        <form id="cart-checkout-form" action="{{ route('customer.cart.checkout') }}" method="POST">
            @csrf
        </form>

        <div class="cart-select-all">
            <label>
                <input
                    type="checkbox"
                    id="cart-select-all"
                    @checked(count($selectedIds) === count($items))
                    aria-label="Pilih semua barang"
                >
                <span>Pilih semua</span>
            </label>
            <span id="cart-selected-count">{{ count($selectedIds) }} barang dipilih</span>
        </div>

        <div class="cart-list">
            @foreach ($items as $item)
                <article class="cart-item" data-cart-subtotal="{{ $item['subtotal'] }}">
                    <label class="cart-select-item">
                        <input
                            type="checkbox"
                            name="selected_items[]"
                            value="{{ $item['product']->id_persediaan }}"
                            form="cart-checkout-form"
                            @checked($item['selected'])
                            aria-label="Pilih {{ $item['product']->nama_barang }} untuk checkout"
                        >
                    </label>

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
                                    value="{{ old('jumlah', $item['quantity']) }}"
                                    min="0.001"
                                    max="{{ $item['product']->stok }}"
                                    step="0.001"
                                    required
                                    aria-label="Jumlah {{ $item['product']->nama_barang }}"
                                >
                                <small class="customer-validation-error" data-quantity-error>{{ $errors->first('jumlah') }}</small>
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
                <span>Total barang dipilih</span>
                <strong id="cart-selected-total">Rp{{ number_format($selectedTotal, 0, ',', '.') }}</strong>
            </div>
            <p>Ongkos kirim dihitung saat checkout jika memilih pengiriman.</p>
            <button
                class="hero-button"
                id="cart-checkout-button"
                type="submit"
                form="cart-checkout-form"
                @disabled(count($selectedIds) === 0)
            >
                Checkout <span aria-hidden="true">→</span>
            </button>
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

    @if (count($items) > 0)
        @push('scripts')
            <script>
                (() => {
                    document.querySelectorAll('.cart-quantity-form').forEach((form) => {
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
                    });

                    const items = [...document.querySelectorAll('.cart-item')];
                    const checkboxes = items.map((item) => item.querySelector('.cart-select-item input'));
                    const selectAll = document.getElementById('cart-select-all');
                    const selectedCount = document.getElementById('cart-selected-count');
                    const selectedTotal = document.getElementById('cart-selected-total');
                    const checkoutButton = document.getElementById('cart-checkout-button');

                    const updateSelectionSummary = () => {
                        const selectedItems = items.filter((item, index) => checkboxes[index].checked);
                        const count = selectedItems.length;
                        const total = selectedItems.reduce(
                            (sum, item) => sum + Number(item.dataset.cartSubtotal),
                            0
                        );

                        selectedCount.textContent = `${count} barang dipilih`;
                        selectedTotal.textContent = `Rp${new Intl.NumberFormat('id-ID').format(total)}`;
                        selectAll.checked = count === items.length;
                        selectAll.indeterminate = count > 0 && count < items.length;
                        checkoutButton.disabled = count === 0;
                    };

                    checkboxes.forEach((checkbox) => checkbox.addEventListener('change', updateSelectionSummary));
                    selectAll.addEventListener('change', () => {
                        checkboxes.forEach((checkbox) => checkbox.checked = selectAll.checked);
                        updateSelectionSummary();
                    });
                })();
            </script>
        @endpush
    @endif
