@extends('layouts.app')

@section('title', 'Pemesanan online | GudangIn')

@section('content')
<section class="page-heading">
    <div>
        <p class="eyebrow">Pesanan online</p>
        <h1>Pemesanan online</h1>
        <p class="lead">Verifikasi pesanan dan pembayaran manual di sini. Pesanan siap masuk ke pengiriman setelah diverifikasi.</p>
    </div>
</section>

<div class="notice notice-info page-notice" role="status">
    {{ $activeOnlineOrdersCount }} pesanan online belum selesai.
    @if ($pendingCodPaymentCount > 0)
        {{ $pendingCodPaymentCount }} pembayaran COD menunggu verifikasi.
    @endif
</div>

@if (session('status'))
    <div class="notice notice-success page-notice">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="notice notice-error page-notice">{{ $errors->first() }}</div>
@endif

<section class="table-panel">
    <div class="table-scroll">
        <table>
            <thead>
                <tr><th>Pesanan</th><th>Pelanggan</th><th>Metode</th><th>Total</th><th>Status</th><th>Bukti / tindakan</th></tr>
            </thead>
            <tbody>
                @forelse ($payments as $payment)
                    @php
                        $ownerArea = request()->routeIs('owner.*');
                        $routePrefix = $ownerArea ? 'owner' : 'employee';
                        $statusLabels = [
                            'AWAITING_PAYMENT' => 'Menunggu pembayaran pelanggan',
                            'AWAITING_VERIFICATION' => 'Menunggu verifikasi bukti',
                            'PENDING' => 'Menunggu konfirmasi pembayaran',
                            'PAID' => 'Lunas',
                            'REJECTED' => 'Bukti ditolak',
                            'FAILED' => 'Gagal',
                            'EXPIRED' => 'Kedaluwarsa',
                            'CANCELLED' => 'Dibatalkan',
                        ];
                        $methodLabels = [
                            'bank_transfer' => 'Transfer bank manual',
                            'transfer_gateway' => 'Transfer bank otomatis',
                            'qris' => 'QRIS',
                            'store_cash' => 'Bayar di toko',
                            'cod' => 'COD',
                        ];
                        $sale = $payment->penjualan;
                        $canVerify = (
                            ($payment->method === 'bank_transfer' && $payment->status === 'AWAITING_VERIFICATION')
                            || ($payment->method === 'store_cash' && $payment->status === 'PENDING')
                            || (
                                $payment->method === 'cod'
                                && $payment->status === 'PENDING'
                                && $sale->jenis_pengiriman === 'pengiriman'
                                && in_array($sale->status_pengiriman, ['DIPROSES', 'SELESAI'], true)
                            )
                            || (
                                $payment->status === 'PAID'
                                && $sale->jenis_pengiriman === 'pengiriman'
                                && $sale->status_pengiriman === 'DIPROSES'
                            )
                        );
                    @endphp
                    <tr>
                        <td>{{ $sale->id_penjualan }}<br><small>{{ $payment->created_at->format('d/m/Y H:i') }}</small></td>
                        <td>{{ $sale->nama_penerima ?: $sale->pelanggan->nama_pelanggan }}<br><small>{{ $sale->telepon_penerima ?: $sale->pelanggan->no_hp }}</small></td>
                        <td>{{ $methodLabels[$payment->method] ?? str_replace('_', ' ', ucfirst($payment->method)) }}</td>
                        <td>Rp{{ number_format((float) $payment->amount, 0, ',', '.') }}</td>
                        <td><span class="status-badge">{{ $statusLabels[$payment->status] ?? $payment->status }}</span></td>
                        <td>
                            @if ($payment->status === 'AWAITING_PAYMENT')
                                <span>Menunggu pelanggan membayar</span>
                            @endif
                            @if ($payment->method === 'qris' && $payment->status === 'PENDING')
                                <span>Menunggu konfirmasi otomatis pembayaran QRIS</span>
                            @elseif ($payment->method === 'qris' && $payment->status === 'PAID')
                                <span>Pembayaran QRIS sudah dikonfirmasi otomatis</span>
                            @endif
                            @if ($payment->method === 'cod' && $payment->status === 'PENDING' && $sale->status_pengiriman === 'SELESAI')
                                <span>Verifikasi pembayaran COD setelah pesanan diterima</span>
                            @endif
                            @if ($payment->proof_path)
                                <a href="{{ route($routePrefix.'.payments.proof', $payment) }}" target="_blank" rel="noopener">Lihat bukti</a>
                            @endif
                            @if ($canVerify)
                                <form method="POST" action="{{ route($routePrefix.'.payments.update', $payment) }}" class="payment-review-actions">
                                    @csrf
                                    <input type="hidden" name="action" value="approve">
                                    <button class="button button-primary" type="submit">Verifikasi</button>
                                </form>
                            @endif
                            @if ($payment->method === 'bank_transfer' && $payment->status === 'AWAITING_VERIFICATION')
                                <form method="POST" action="{{ route($routePrefix.'.payments.update', $payment) }}" class="payment-review-actions">
                                    @csrf
                                    <input type="hidden" name="action" value="reject">
                                    <label>Alasan penolakan
                                        <input name="rejection_reason" maxlength="255" required>
                                    </label>
                                    <button class="button button-secondary" type="submit">Tolak bukti</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td class="empty-cell" colspan="6">Tidak ada pesanan online yang masih berjalan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination-wrap">{{ $payments->links() }}</div>
</section>

<section class="page-heading">
    <div>
        <p class="eyebrow">Ambil di toko</p>
        <h2>Pesanan siap diambil</h2>
    </div>
</section>
<section class="table-panel">
    <div class="table-scroll">
        <table>
            <thead>
                <tr><th>Pesanan</th><th>Pelanggan</th><th>Pembayaran</th><th>Status</th><th>Aksi</th></tr>
            </thead>
            <tbody>
                @forelse ($pickupOrders as $order)
                    @php $latestPayment = $order->payments->first(); @endphp
                    <tr>
                        <td>{{ $order->id_penjualan }}</td>
                        <td>{{ $order->nama_penerima ?: $order->pelanggan->nama_pelanggan }}</td>
                        <td>{{ $latestPayment?->status ?? $order->status_pembayaran }}</td>
                        <td>{{ $order->status_pengiriman }}</td>
                        <td>
                            @if ($order->status_pembayaran === 'TERBAYAR')
                                <form method="POST" action="{{ route(request()->routeIs('owner.*') ? 'owner.payments.pickup.complete' : 'employee.payments.pickup.complete', $order) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button class="button button-primary" type="submit">Tandai selesai diambil</button>
                                </form>
                            @else
                                <span class="muted">Lunasi pembayaran dahulu</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td class="empty-cell" colspan="5">Tidak ada pesanan yang menunggu diambil.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
