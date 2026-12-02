
@extends('customer.layouts.app')

@section('title', 'Pesanan Saya')

@section('content')
<section class="customer-flow orders-page">
    @php
        $orderStageFor = static fn ($sale) => match ($sale->status_pengiriman) {
            'DIPROSES', 'DISIAPKAN', 'SIAP_DIAMBIL' => 'processing',
            'DALAM_PENGIRIMAN' => 'shipped',
            'SELESAI' => 'completed',
            default => 'other',
        };
        $deliveryLabels = [
            'DIPROSES' => 'Diproses',
            'DISIAPKAN' => 'Disiapkan',
            'DALAM_PENGIRIMAN' => 'Dikirim',
            'SIAP_DIAMBIL' => 'Siap diambil',
            'SELESAI' => 'Selesai',
            'DIBATALKAN' => 'Dibatalkan',
        ];
        $stageCounts = $sales->countBy($orderStageFor);
    @endphp

    <div class="section-heading">
        <div>
            <span class="eyebrow">RIWAYAT TRANSAKSI</span>
            <h2>Pesanan Saya<span>.</span></h2>
            <p>Berikut daftar pesanan yang sudah kamu buat.</p>
        </div>
    </div>

    @if (session('success'))
        <div class="customer-alert success orders-received-notice" role="status">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="customer-alert error" role="alert">{{ $errors->first() }}</div>
    @endif

    <div class="order-stages" role="group" aria-label="Filter pesanan berdasarkan status">
        <button class="order-stage" type="button" data-order-filter="processing" aria-label="Diproses, {{ $stageCounts->get('processing', 0) }} pesanan" aria-controls="orders-list" aria-pressed="false" @disabled($sales->isEmpty())>
            <span class="order-stage-count" aria-hidden="true" @if ($stageCounts->get('processing', 0) === 0) hidden @endif>{{ $stageCounts->get('processing', 0) }}</span>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 2.2c5.4 0 9.8 4.4 9.8 9.8"/>
                <path d="m14 1.2-2 1 2 1"/>
                <path d="M12 21.8c-5.4 0-9.8-4.4-9.8-9.8"/>
                <path d="m10 20.8 2 1-2 1"/>
                <g transform="translate(12 12) scale(.68) translate(-12 -12)">
                    <path d="M19.14 12.94c.04-.3.06-.62.06-.94s-.02-.64-.07-.94l2.03-1.58a.5.5 0 0 0 .12-.61l-1.92-3.32a.5.5 0 0 0-.59-.21l-2.39.96a7.3 7.3 0 0 0-1.62-.93l-.36-2.52a.5.5 0 0 0-.5-.42h-3.8a.5.5 0 0 0-.5.42L9.24 5.37c-.59.24-1.13.56-1.62.93l-2.39-.96a.5.5 0 0 0-.59.21L2.72 8.87a.5.5 0 0 0 .12.61l2.03 1.58c-.05.3-.07.62-.07.94s.02.64.07.94l-2.03 1.58a.5.5 0 0 0-.12.61l1.92 3.32a.5.5 0 0 0 .59.21l2.39-.96c.5.38 1.03.69 1.62.93l.36 2.52a.5.5 0 0 0 .5.42h3.8a.5.5 0 0 0 .5-.42l.36-2.52a7.3 7.3 0 0 0 1.62-.93l2.39.96a.5.5 0 0 0 .59-.21l1.92-3.32a.5.5 0 0 0-.12-.61z"/>
                    <circle cx="12" cy="12" r="3.5"/>
                </g>
            </svg>
            <span>Diproses</span>
        </button>
        <button class="order-stage" type="button" data-order-filter="shipped" aria-label="Dikirim, {{ $stageCounts->get('shipped', 0) }} pesanan" aria-controls="orders-list" aria-pressed="false" @disabled($sales->isEmpty())>
            <span class="order-stage-count" aria-hidden="true" @if ($stageCounts->get('shipped', 0) === 0) hidden @endif>{{ $stageCounts->get('shipped', 0) }}</span>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M3 7h11v11H3zM14 11h4l3 3v4h-7z"/>
                <circle cx="7.5" cy="19" r="1.5"/>
                <circle cx="18" cy="19" r="1.5"/>
            </svg>
            <span>Dikirim</span>
        </button>
        <button class="order-stage" type="button" data-order-filter="completed" aria-label="Selesai, {{ $stageCounts->get('completed', 0) }} pesanan baru" aria-controls="orders-list" aria-pressed="false" @disabled($sales->isEmpty())>
            <span class="order-stage-count" data-order-count="completed" aria-hidden="true" @if ($stageCounts->get('completed', 0) === 0) hidden @endif>{{ $stageCounts->get('completed', 0) }}</span>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="9"/>
                <path d="m8 12 2.5 2.5L16 9"/>
            </svg>
            <span>Selesai</span>
        </button>
    </div>

    @if ($sales->isEmpty())
        <div class="customer-alert">
            Belum ada pesanan. Yuk, mulai belanja di GudangIn!
        </div>
    @else
        <div class="orders-list" id="orders-list">
            @foreach ($sales as $sale)
                @php
                    $orderStage = $orderStageFor($sale);
                @endphp
                <article class="order-card" data-order-stage="{{ $orderStage }}" data-order-id="{{ $sale->id_penjualan }}" hidden>
                    <div class="order-card-heading">
                        <div>
                            <span class="order-card-label">Nomor pesanan</span>
                            <strong class="order-number">{{ $sale->id_penjualan }}</strong>
                        </div>
                        <div class="order-date">
                            <span class="order-card-label">Tanggal</span>
                            <time datetime="{{ \Carbon\Carbon::parse($sale->tanggal)->toDateString() }}">
                                {{ \Carbon\Carbon::parse($sale->tanggal)->format('d/m/Y') }}
                            </time>
                        </div>
                    </div>

                    <div class="order-card-statuses">
                        <div class="order-status">
                            <span class="order-card-label">Status pembayaran</span>
                            <strong class="order-status-badge order-payment-status">{{ $sale->status_pembayaran }}</strong>
                        </div>
                        <div class="order-status">
                            <span class="order-card-label">Status pengiriman</span>
                            <div class="order-delivery-actions">
                                <strong class="order-status-badge order-delivery-status">{{ $deliveryLabels[$sale->status_pengiriman] ?? $sale->status_pengiriman }}</strong>
                                @php
                                    $orderPayment = $sale->payments->first();
                                    $canConfirmReceived = $sale->status_pengiriman === 'DALAM_PENGIRIMAN'
                                        && $orderPayment
                                        && ($orderPayment->status === 'PAID' || $orderPayment->method === 'cod');
                                @endphp
                                @if ($canConfirmReceived)
                                    <form method="POST" action="{{ route('customer.orders.received', $sale) }}">
                                        @csrf
                                        <button class="order-received-button" type="submit">Pesanan diterima</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                </article>
            @endforeach
            <p class="order-filter-empty" role="status" hidden>Belum ada pesanan pada tahap ini.</p>
        </div>
    @endif
</section>
@endsection

@push('scripts')
    <script>
        (() => {
            const page = document.querySelector('.orders-page');
            const buttons = page?.querySelectorAll('[data-order-filter]');
            const cards = page?.querySelectorAll('.order-card');
            const emptyMessage = page?.querySelector('.order-filter-empty');

            if (!buttons || !cards || !emptyMessage) {
                return;
            }

            const completedCards = [...cards].filter((card) => card.dataset.orderStage === 'completed');
            const completedBadge = page.querySelector('[data-order-count="completed"]');
            const readCompletedIds = new Set(
                (window.localStorage.getItem('gudangin:read-completed-orders') || '')
                    .split(',')
                    .filter(Boolean)
            );
            const updateCompletedBadge = () => {
                const unreadCount = completedCards.filter((card) => !readCompletedIds.has(card.dataset.orderId)).length;
                completedBadge.textContent = String(unreadCount);
                completedBadge.hidden = unreadCount === 0;
                page.querySelector('[data-order-filter="completed"]').setAttribute(
                    'aria-label',
                    `Selesai, ${unreadCount} pesanan baru`
                );
            };

            cards.forEach((card) => {
                card.hidden = true;
            });
            emptyMessage.hidden = true;
            updateCompletedBadge();

            buttons.forEach((button) => {
                button.addEventListener('click', () => {
                    const resetFilter = button.getAttribute('aria-pressed') === 'true';
                    const selectedStage = resetFilter ? null : button.dataset.orderFilter;
                    let visibleCount = 0;

                    buttons.forEach((item) => {
                        item.setAttribute('aria-pressed', String(!resetFilter && item === button));
                    });

                    if (!resetFilter && selectedStage === 'completed') {
                        completedCards.forEach((card) => readCompletedIds.add(card.dataset.orderId));
                        window.localStorage.setItem(
                            'gudangin:read-completed-orders',
                            [...readCompletedIds].join(',')
                        );
                        updateCompletedBadge();
                    }

                    cards.forEach((card) => {
                        const isVisible = selectedStage !== null && card.dataset.orderStage === selectedStage;
                        card.hidden = !isVisible;
                        visibleCount += Number(isVisible);
                    });

                    emptyMessage.hidden = selectedStage === null || visibleCount > 0;
                });
            });

            if (new URLSearchParams(window.location.search).get('received') === '1') {
                page.querySelector('[data-order-filter="completed"]')?.click();
                window.history.replaceState({}, '', window.location.pathname);
            }
        })();
    </script>
@endpush
