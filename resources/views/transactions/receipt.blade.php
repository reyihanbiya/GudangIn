<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Struk {{ $penjualan->id_penjualan }}</title>
    <style>
        @page { margin: 10px; }
        body { color: #302820; font-family: DejaVu Sans, sans-serif; font-size: 9px; }
        .receipt { width: 100%; }
        .center { text-align: center; }
        .brand { margin: 0 0 4px; color: #764c2d; font-size: 17px; font-weight: bold; }
        h1 { margin: 0 0 3px; font-size: 11px; }
        .muted { color: #74675d; }
        .rule { margin: 8px 0; border-top: 1px dashed #8b7b6e; }
        .metadata, .items, .totals { width: 100%; border-collapse: collapse; }
        .metadata td { padding: 2px 0; vertical-align: top; }
        .metadata td:first-child { width: 34%; color: #74675d; }
        .items { margin-top: 6px; }
        .item-name { padding: 5px 0 1px; font-weight: bold; }
        .item-detail td { padding: 1px 0 5px; vertical-align: top; }
        .item-detail td:last-child, .totals td:last-child { text-align: right; white-space: nowrap; }
        .totals td { padding: 2px 0; }
        .grand-total td { padding-top: 5px; border-top: 1px dashed #8b7b6e; font-size: 10px; font-weight: bold; }
        .footer { margin-top: 11px; text-align: center; }
    </style>
</head>
<body>
    <main class="receipt">
        <header class="center">
            <p class="brand">GudangIn</p>
            <h1>STRUK PENJUALAN</h1>
            <p class="muted">Terima kasih telah berbelanja</p>
        </header>

        <div class="rule"></div>
        <table class="metadata">
            <tr><td>No. transaksi</td><td>{{ $penjualan->id_penjualan }}</td></tr>
            <tr><td>Tanggal</td><td>{{ \Illuminate\Support\Carbon::parse($penjualan->tanggal)->translatedFormat('d F Y') }}</td></tr>
            <tr><td>Pelanggan</td><td>{{ $penjualan->pelanggan?->nama_pelanggan ?? 'Pelanggan umum' }}</td></tr>
            @if ($penjualan->metode_pembayaran)
                <tr><td>Pembayaran</td><td>{{ $penjualan->metode_pembayaran }}</td></tr>
            @endif
        </table>

        <div class="rule"></div>
        <table class="items">
            <tbody>
                @foreach ($penjualan->detailPenjualan as $detail)
                    <tr><td class="item-name" colspan="2">{{ $detail->persediaan?->nama_barang ?? 'Barang tidak tersedia' }}</td></tr>
                    <tr class="item-detail">
                        <td>{{ \App\Support\QuantityFormatter::format($detail->jumlah_barang) }} {{ $detail->satuan ?: ($detail->persediaan?->satuan ?? '') }} × Rp {{ number_format((float) $detail->harga_satuan, 0, ',', '.') }}</td>
                        <td>Rp {{ number_format((float) $detail->harga_satuan * (float) $detail->jumlah_barang, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="rule"></div>
        <table class="totals">
            <tr><td>Subtotal</td><td>Rp {{ number_format($itemsTotal, 0, ',', '.') }}</td></tr>
            @if ($deliveryFee > 0)
                <tr><td>Biaya pengiriman</td><td>Rp {{ number_format($deliveryFee, 0, ',', '.') }}</td></tr>
            @endif
            <tr class="grand-total"><td>TOTAL</td><td>Rp {{ number_format($total, 0, ',', '.') }}</td></tr>
        </table>

        <footer class="footer">
            <span class="muted">Dilayani oleh {{ $penjualan->pegawai?->nama_pegawai ?? 'Pegawai' }}</span>
        </footer>
    </main>
</body>
</html>
