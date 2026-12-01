<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Penawaran {{ $penawaran->kode }} | GudangIn</title>
    <style>
        body { color: #302820; font: 12px DejaVu Sans, sans-serif; }
        h1 { margin: 0 0 4px; color: #764c2d; font-size: 22px; }
        h2 { margin: 24px 0 8px; font-size: 14px; }
        p { margin: 4px 0; }
        .muted { color: #82766b; }
        table { width: 100%; margin-top: 18px; border-collapse: collapse; }
        th, td { padding: 8px; border: 1px solid #e8dfd7; text-align: left; }
        th { background: #f4ece5; }
        .right { text-align: right; }
        .total { margin-top: 14px; text-align: right; font-size: 16px; font-weight: bold; }
        .notice { margin-top: 24px; padding: 10px; background: #f8f3ee; color: #765a43; }
    </style>
</head>
<body>
    <h1>GudangIn</h1>
    <p class="muted">Penawaran kebutuhan material</p>
    <p><strong>Kode:</strong> {{ $penawaran->kode }}</p>
    <p><strong>Tanggal:</strong> {{ $penawaran->created_at?->format('d/m/Y') }}</p>
    <p><strong>Pelanggan:</strong> {{ $penawaran->nama_pelanggan }}</p>
    @if ($penawaran->no_telepon)<p><strong>No. telepon:</strong> {{ $penawaran->no_telepon }}</p>@endif
    @if ($penawaran->alamat_pengiriman)<p><strong>Alamat pengiriman:</strong> {{ $penawaran->alamat_pengiriman }}</p>@endif

    @if ($penawaran->pekerjaan)
        <h2>Rencana Pengerjaan</h2>
        @foreach ($penawaran->pekerjaan as $work)
            <p>{{ $work['nama'] ?? 'Pekerjaan' }} · volume {{ $work['volume_input'] }} @if (! empty($work['tebal_cm'])) · tebal {{ $work['tebal_cm'] }} cm @endif @if (! empty($work['jumlah_lapis'])) · {{ $work['jumlah_lapis'] }} lapis @endif</p>
        @endforeach
    @endif

    <table>
        <thead><tr><th>Material</th><th>Kebutuhan teknis</th><th>Jumlah jual</th><th class="right">Harga satuan</th><th class="right">Subtotal</th></tr></thead>
        <tbody>
            @foreach ($penawaran->items as $item)
                <tr>
                    <td>{{ $item->barang?->nama_barang ?? $item->nama_material }}</td>
                    <td>{{ $item->jumlah_hitung ?? 'secukupnya' }} {{ $item->satuan_hitung ?? $item->satuan_jual }}</td>
                    <td>{{ $item->barang_id ? $item->jumlah_dibulatkan.' '.$item->satuan_jual : 'Barang belum tersedia' }}</td>
                    <td class="right">{{ $item->barang_id && (float) $item->harga_satuan > 0 ? 'Rp'.number_format((float) $item->harga_satuan, 0, ',', '.') : '—' }}</td>
                    <td class="right">{{ $item->barang_id && (float) $item->harga_satuan > 0 ? 'Rp'.number_format((float) $item->subtotal, 0, ',', '.') : '—' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <p class="total">Total: Rp{{ number_format((float) $penawaran->total, 0, ',', '.') }}</p>
    @if ($penawaran->catatan)<p><strong>Catatan:</strong> {{ $penawaran->catatan }}</p>@endif
    <p class="notice">Kebutuhan material dan harga pada dokumen ini merupakan perkiraan. Koefisien perlu diverifikasi di lapangan.</p>
</body>
</html>
