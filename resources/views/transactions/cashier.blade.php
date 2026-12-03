@extends('layouts.app')

@section('title', 'Kasir | GudangIn')

@section('content')
    <div class="cashier-screen">
        <section class="cashier-catalog" aria-label="Katalog barang">
            @if ($errors->any())
                <div class="notice notice-error cashier-notice">{{ $errors->first() }}</div>
            @endif
            @if (session('status'))
                <div class="notice notice-success cashier-notice">{{ session('status') }}</div>
            @endif
            <div class="cashier-search-row">
                <label class="cashier-search">
                    <span aria-hidden="true">⌕</span>
                    <input id="cashier-search" type="search" placeholder="Cari nama atau kode barang..." autocomplete="off">
                    <kbd>/</kbd>
                </label>
                <button class="material-button material-button-primary cashier-project-button" type="button" onclick="window.dispatchEvent(new CustomEvent('open-material-calculator'))">Hitung dari proyek</button>
            </div>
            <livewire:material-calculator-modal />
            <div class="cashier-categories" id="cashier-categories" aria-label="Filter kategori"></div>
            <div class="cashier-products" id="cashier-products">
                @forelse ($products as $product)
                    <article
                        class="cashier-product-card"
                        data-product-card
                        data-id="{{ $product->id_persediaan }}"
                        data-name="{{ $product->nama_barang }}"
                        data-category="{{ $product->kategori_barang ?: 'Lainnya' }}"
                        data-unit="{{ $product->satuan }}"
                        data-stock="{{ $product->stok }}"
                        data-price="{{ $product->harga_jual ?? '' }}"
                    >
                        <div class="cashier-product-details">
                            <h2>{{ $product->nama_barang }}</h2>
                            <p>Kode: {{ $product->id_persediaan }}</p>
                            <strong class="cashier-product-price">
                                @if ($product->harga_jual !== null)
                                    Rp{{ number_format((float) $product->harga_jual, 0, ',', '.') }} / {{ $product->satuan }}
                                @else
                                    Harga belum diatur
                                @endif
                            </strong>
                            <span class="cashier-stock">Stok: {{ $product->stok_dengan_satuan }}</span>
                        </div>
                        <button
                            class="cashier-add-button"
                            type="button"
                            data-add-product
                            aria-label="Tambah {{ $product->nama_barang }} ke keranjang"
                            @disabled($product->harga_jual === null || (float) $product->harga_jual <= 0)
                        >+</button>
                    </article>
                @empty
                    <div class="cashier-empty-catalog">Belum ada barang yang memiliki stok. Tambahkan persediaan atau catat pembelian terlebih dahulu.</div>
                @endforelse
            </div>
        </section>

        <aside class="cashier-cart" aria-label="Keranjang transaksi">
            <div class="cashier-cart-heading">
                <h2>Keranjang</h2>
                <span id="cashier-cart-count">0</span>
                <button class="cashier-clear-button" type="button" id="cashier-clear" aria-label="Kosongkan keranjang">Kosongkan</button>
            </div>
            <form method="POST" action="{{ route('employee.penjualan.cashier.store') }}" id="cashier-checkout-form">
                @csrf
                <input type="hidden" name="tanggal" value="{{ today()->toDateString() }}">
                <div class="cashier-new-customer-fields" id="cashier-new-customer-fields">
                    <div class="cashier-new-customer-heading">
                        <h3>Data pelanggan</h3>
                        <p>Transaksi yang dikirim akan tersedia di menu Pengiriman.</p>
                    </div>
                    <label>
                        <span>Nama pelanggan</span>
                        <input type="text" name="pelanggan_baru[nama_pelanggan]" maxlength="100" value="{{ old('pelanggan_baru.nama_pelanggan') }}" autocomplete="name">
                    </label>
                    <label>
                        <span>No. telepon</span>
<input
    type="tel"
    name="pelanggan_baru[no_hp]"
    required
    minlength="10"
    maxlength="15"
    pattern="(08[1-9][0-9]{7,11}|\+628[1-9][0-9]{7,11})"
    inputmode="tel"
    placeholder="Contoh: 081234567890"
    value="{{ old('pelanggan_baru.no_hp') }}"
    autocomplete="tel"
>
                    </label>
                    <label>
                        <span>Dikirim atau tidak</span>
                        <select name="dikirim" id="cashier-delivery" required>
                            <option value="ya" @selected(old('dikirim', 'ya') === 'ya')>Dikirim</option>
                            <option value="tidak" @selected(old('dikirim') === 'tidak')>Tidak dikirim</option>
                        </select>
                    </label>
                    <label class="cashier-address-field" id="cashier-address-field">
                        <span>Alamat pengiriman</span>
                        <textarea name="pelanggan_baru[alamat]" maxlength="255" rows="2" autocomplete="street-address">{{ old('pelanggan_baru.alamat') }}</textarea>
                    </label>
                </div>

                <div class="cashier-cart-lines" id="cashier-cart-lines" aria-live="polite"></div>
                <p class="cashier-cart-empty" id="cashier-cart-empty">
                    <span aria-hidden="true">🛒</span>
                    <strong>Keranjang masih kosong</strong>
                    <span>Pilih barang untuk memulai transaksi baru.</span>
                </p>
                <div class="cashier-cart-footer">
                    <div class="cashier-subtotal"><span>Subtotal</span><strong id="cashier-subtotal">Rp0</strong></div>
                    <div class="cashier-total"><span>Total</span><strong id="cashier-total">Rp0</strong></div>
                    <fieldset class="cashier-payment-method">
                        <legend>Metode pembayaran</legend>
                        <div class="cashier-payment-options">
                            <label class="cashier-payment-option">
                                <input type="radio" name="metode_pembayaran" value="qris" @checked(old('metode_pembayaran', 'qris') === 'qris') required>
                                <span class="cashier-payment-option-card">
                                    <span class="cashier-payment-icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                                            <rect x="3" y="3" width="7" height="7" rx="1"/>
                                            <rect x="14" y="3" width="7" height="7" rx="1"/>
                                            <rect x="3" y="14" width="7" height="7" rx="1"/>
                                            <path d="M14 14h3v3h-3zM20 14v2M17 20h4M20 18v3"/>
                                        </svg>
                                    </span>
                                    <span class="cashier-payment-copy"><strong>QRIS</strong><small>Bayar dengan pindai QR</small></span>
                                </span>
                            </label>
                            <label class="cashier-payment-option">
                                <input type="radio" name="metode_pembayaran" value="store_cash" @checked(old('metode_pembayaran') === 'store_cash') required>
                                <span class="cashier-payment-option-card">
                                    <span class="cashier-payment-icon" aria-hidden="true">Rp</span>
                                    <span class="cashier-payment-copy"><strong>Cash</strong><small>Bayar langsung di kasir</small></span>
                                </span>
                            </label>
                        </div>
                    </fieldset>
                    <button class="cashier-checkout-button" id="cashier-checkout" type="submit" disabled>
                        <span id="cashier-checkout-label">{{ old('metode_pembayaran', 'qris') === 'store_cash' ? 'Selesaikan pembayaran cash' : (config('services.xendit.simulation') ? 'Buat QR Simulasi' : 'Bayar QRIS') }}</span>
                        <span aria-hidden="true">→</span>
                    </button>
                    <p class="cashier-checkout-hint" id="cashier-checkout-hint">
                        @if (old('metode_pembayaran', 'qris') === 'store_cash')
                            Pembayaran tunai dicatat langsung di kasir
                        @else
                            {{ config('services.xendit.simulation') ? 'Mode simulasi · tidak ada pembayaran sungguhan' : 'Pembayaran aman melalui Xendit' }}
                        @endif
                    </p>
                </div>
            </form>
        </aside>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const productCards = [...document.querySelectorAll('[data-product-card]')];
            const search = document.getElementById('cashier-search');
            const categories = document.getElementById('cashier-categories');
            const cartContainer = document.getElementById('cashier-cart-lines');
            const cartEmpty = document.getElementById('cashier-cart-empty');
            const cartCount = document.getElementById('cashier-cart-count');
            const newCustomerFields = document.getElementById('cashier-new-customer-fields');
            const newCustomerName = newCustomerFields.querySelector('[name="pelanggan_baru[nama_pelanggan]"]');
            const newCustomerPhone = newCustomerFields.querySelector('[name="pelanggan_baru[no_hp]"]');
            const newCustomerAddress = newCustomerFields.querySelector('[name="pelanggan_baru[alamat]"]');
            const deliverySelect = document.getElementById('cashier-delivery');
            const addressField = document.getElementById('cashier-address-field');
            const checkout = document.getElementById('cashier-checkout');
            const checkoutHint = document.getElementById('cashier-checkout-hint');
            const checkoutLabel = document.getElementById('cashier-checkout-label');
            const paymentMethodOptions = document.querySelectorAll('input[name="metode_pembayaran"]');
            const qrisSimulation = @json((bool) config('services.xendit.simulation'));
            const money = (amount) => `Rp${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(amount || 0)}`;
            const cart = new Map();
            let activeCategory = 'Semua barang';

            window.addEventListener('material-cart-add', (event) => {
                const detail = event.detail || {};
                (detail.items || []).forEach((item) => {
                    const id = String(item.id || item.id_persediaan);
                    const current = cart.get(id);
                    if (current) {
                        current.quantity = Math.round((Number(current.quantity) + Number(item.quantity)) * 1000) / 1000;
                        current.stock = Number(item.stock);
                    } else {
                        cart.set(id, {
                            name: item.name,
                            unit: item.unit,
                            price: item.price,
                            quantity: Number(item.quantity),
                            stock: Number(item.stock),
                        });
                    }
                });
                if (detail.customer) {
                    newCustomerName.value = detail.customer.name || newCustomerName.value;
                    newCustomerPhone.value = detail.customer.phone || newCustomerPhone.value;
                    newCustomerAddress.value = detail.customer.address || newCustomerAddress.value;
                }
                renderCart();
            });

            newCustomerName.required = true;

            function updateDeliveryFields() {
                const isDelivery = deliverySelect.value === 'ya';
                addressField.hidden = !isDelivery;
                newCustomerAddress.disabled = !isDelivery;
                newCustomerAddress.required = isDelivery;
                updateSummary();
            }

            function updateSummary() {
                let total = 0;
                cart.forEach((item) => {
                    total += (Number(item.price) || 0) * (Number(item.quantity) || 0);
                });
                cartCount.textContent = cart.size;
                document.getElementById('cashier-subtotal').textContent = money(total);
                document.getElementById('cashier-total').textContent = money(total);
                const selectedMethod = document.querySelector('input[name="metode_pembayaran"]:checked')?.value || 'qris';
                if (selectedMethod === 'store_cash') {
                    checkoutLabel.textContent = 'Selesaikan pembayaran cash';
                    checkoutHint.textContent = `${cart.size} jenis barang dipilih · pembayaran tunai`;
                } else {
                    checkoutLabel.textContent = qrisSimulation ? 'Buat QR Simulasi' : 'Bayar QRIS';
                    checkoutHint.textContent = qrisSimulation
                        ? `${cart.size} jenis barang dipilih · mode simulasi`
                        : `${cart.size} jenis barang dipilih · QRIS`;
                }
                const needsAddress = deliverySelect.value === 'ya';
                const customerIsValid = Boolean(newCustomerName.value.trim()
                    && (!needsAddress || newCustomerAddress.value.trim()));
                checkout.disabled = cart.size === 0 || !customerIsValid
                    || [...cart.values()].some((item) => !Number.isFinite(Number(item.price)) || Number(item.price) <= 0
                        || !Number.isFinite(Number(item.quantity)) || Number(item.quantity) <= 0 || Number(item.quantity) > item.stock);
            }

            const categoryNames = [...new Set(productCards.map((card) => card.dataset.category))].sort((a, b) => a.localeCompare(b, 'id'));
            ['Semua barang', ...categoryNames].forEach((name) => {
                const button = document.createElement('button');
                button.className = 'cashier-category-button';
                button.type = 'button';
                button.textContent = name;
                button.setAttribute('aria-pressed', name === activeCategory ? 'true' : 'false');
                button.addEventListener('click', () => {
                    activeCategory = name;
                    categories.querySelectorAll('button').forEach((item) => item.setAttribute('aria-pressed', String(item.textContent === name)));
                    filterProducts();
                });
                categories.appendChild(button);
            });

            function filterProducts() {
                const term = search.value.trim().toLocaleLowerCase('id-ID');
                productCards.forEach((card) => {
                    const matchesSearch = `${card.dataset.name} ${card.dataset.id} ${card.dataset.category}`.toLocaleLowerCase('id-ID').includes(term);
                    const matchesCategory = activeCategory === 'Semua barang' || card.dataset.category === activeCategory;
                    card.hidden = !matchesSearch || !matchesCategory;
                });
            }

            function renderCart() {
                cartContainer.replaceChildren();

                cart.forEach((item, id) => {
                    const lineTotal = (Number(item.price) || 0) * (Number(item.quantity) || 0);

                    const row = document.createElement('div');
                    row.className = 'cashier-cart-line';
                    row.innerHTML = `
                        <div class="cashier-line-heading">
                            <strong></strong>
                            <button type="button" data-remove-item aria-label="Hapus barang dari keranjang">×</button>
                        </div>
                        <div class="cashier-price-label">
                            <span>Harga satuan</span>
                            <strong data-price></strong>
                        </div>
                        <div class="cashier-line-bottom">
                            <div class="cashier-quantity">
                                <button type="button" data-decrease aria-label="Kurangi jumlah">−</button>
                               <input type="number" min="0.001" step="0.001" inputmode="decimal" data-quantity aria-label="Jumlah barang">
                                <span class="cashier-unit"></span>
                                <button type="button" data-increase aria-label="Tambah jumlah">+</button>
                            </div>
                            <strong data-line-total></strong>
                        </div>`;
                    row.dataset.id = id;
                    row.querySelector('.cashier-line-heading strong').textContent = item.name;
                    row.querySelector('[data-price]').textContent = money(item.price);
                    row.querySelector('[data-quantity]').value = item.quantity;
                    row.querySelector('.cashier-unit').textContent = item.unit;
                    row.querySelector('[data-line-total]').textContent = money(lineTotal);
                    cartContainer.appendChild(row);
                });

                cartEmpty.hidden = cart.size > 0;
                updateSummary();
            }

            productCards.forEach((card) => {
                card.querySelector('[data-add-product]').addEventListener('click', () => {
                    const id = card.dataset.id;
                    const current = cart.get(id);
                    if (current) {
                        if (current.quantity >= Number(card.dataset.stock)) return;
                        current.quantity += 1;
                    } else {
                        cart.set(id, {
                            name: card.dataset.name,
                            unit: card.dataset.unit,
                            price: card.dataset.price,
                            quantity: Math.min(1, Number(card.dataset.stock)),
                            stock: Number(card.dataset.stock),
                        });
                    }
                    renderCart();
                });
            });

            cartContainer.addEventListener('input', (event) => {
                if (!event.target.matches('[data-quantity]')) return;
                const row = event.target.closest('.cashier-cart-line');
                const item = cart.get(row.dataset.id);
                item.quantity = event.target.value === '' ? '' : Number(event.target.value);
                row.querySelector('[data-line-total]').textContent = money((Number(item.price) || 0) * (Number(item.quantity) || 0));
                updateSummary();
            });

            cartContainer.addEventListener('click', (event) => {
                const row = event.target.closest('.cashier-cart-line');
                if (!row) return;
                const item = cart.get(row.dataset.id);
                if (event.target.closest('[data-remove-item]')) {
                    cart.delete(row.dataset.id);
                } else if (event.target.closest('[data-decrease]')) {
                    item.quantity = Math.round((Number(item.quantity) - 1) * 1000) / 1000;
                    if (item.quantity <= 0) cart.delete(row.dataset.id);
                } else if (event.target.closest('[data-increase]')) {
                    if (Number(item.quantity) < item.stock) {
                        item.quantity = Math.min(item.stock, Math.round((Number(item.quantity) + 1) * 1000) / 1000);
                    }
                } else {
                    return;
                }
                renderCart();
            });

            document.getElementById('cashier-clear').addEventListener('click', () => {
                cart.clear();
                renderCart();
            });
            search.addEventListener('input', filterProducts);
            newCustomerFields.addEventListener('input', updateSummary);
            deliverySelect.addEventListener('change', updateDeliveryFields);
            paymentMethodOptions.forEach((option) => option.addEventListener('change', updateSummary));
            document.addEventListener('keydown', (event) => {
                if (event.key === '/' && !['INPUT', 'SELECT', 'TEXTAREA'].includes(document.activeElement.tagName)) {
                    event.preventDefault();
                    search.focus();
                }
            });

            document.getElementById('cashier-checkout-form').addEventListener('submit', (event) => {
                if (checkout.disabled) {
                    event.preventDefault();
                    return;
                }
                cartContainer.querySelectorAll('[data-cashier-hidden]').forEach((input) => input.remove());
                [...cart.entries()].forEach(([id, item], index) => {
                    [['id_persediaan', id], ['jumlah_barang', item.quantity], ['harga_satuan', item.price]].forEach(([field, value]) => {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = `items[${index}][${field}]`;
                        input.value = value;
                        input.dataset.cashierHidden = '';
                        cartContainer.appendChild(input);
                    });
                });
                checkout.disabled = true;
            });

            @if (old('items'))
                const oldItems = @json(old('items'));
                oldItems.forEach((item) => {
                    const card = productCards.find((product) => product.dataset.id === item.id_persediaan);
                    const quantity = Number(item.jumlah_barang);
                    if (!card || !Number.isFinite(quantity) || quantity <= 0) return;
                    cart.set(card.dataset.id, {
                        name: card.dataset.name,
                        unit: card.dataset.unit,
                        price: item.harga_satuan || '',
                        quantity: Math.min(quantity, Number(card.dataset.stock)),
                        stock: Number(card.dataset.stock),
                    });
                });
            @endif
            @if (session('material_cart'))
                const materialCart = @json(session('material_cart'));
                (materialCart.items || []).forEach((item) => {
                    cart.set(String(item.id), {
                        name: item.name,
                        unit: item.unit,
                        price: item.price,
                        quantity: Number(item.quantity),
                        stock: Number(item.stock),
                    });
                });
                if (materialCart.customer) {
                    newCustomerName.value = materialCart.customer.name || '';
                    newCustomerPhone.value = materialCart.customer.phone || '';
                    newCustomerAddress.value = materialCart.customer.address || '';
                }
            @endif
            updateDeliveryFields();
            renderCart();
        });
    </script>
@endpush
