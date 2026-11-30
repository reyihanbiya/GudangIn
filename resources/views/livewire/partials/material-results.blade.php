@if ($calculation !== [])
    @php($hasShortage = collect($calculation['materials'])->contains(fn ($material) => $material['status_stok'] === 'kurang'))
    @if ($hasShortage)
        <div class="material-alert">Ada material dengan stok kurang. Perkiraan tetap dapat digunakan, tetapi kasir akan memeriksa stok saat checkout.</div>
    @endif
    <div class="material-table-wrap">
        <table class="material-table">
            <thead>
                <tr><th>Material</th><th>Kebutuhan teknis</th><th>Jumlah jual</th><th>Harga satuan</th><th>Subtotal</th><th>Stok</th><th>Status</th></tr>
            </thead>
            <tbody>
                @foreach ($calculation['materials'] as $material)
                    <tr>
                        <td>
                            <strong>{{ $material['barang']?->nama_barang ?? $material['nama_material'] }}</strong>
                            @unless ($material['tersedia'])
                                <span class="material-badge material-badge-missing">Barang belum tersedia</span>
                            @endunless
                        </td>
                        <td>
                            {{ $material['jumlah_hitung'] ?? 'secukupnya' }}
                            {{ $material['satuan_koefisien'] }}
                        </td>
                        <td>
                            @if ($material['tersedia'])
                                {{ $material['jumlah_dibulatkan'] }} {{ $material['satuan_jual'] }}
                            @else
                                —
                            @endif
                        </td>
                        <td>{{ ! $material['tersedia'] ? '—' : ($material['harga_tersedia'] ? 'Rp'.number_format((float) $material['harga_satuan'], 0, ',', '.') : 'Belum diatur') }}</td>
                        <td>{{ $material['tersedia'] ? 'Rp'.number_format((float) $material['subtotal'], 0, ',', '.') : '—' }}</td>
                        <td>{{ $material['tersedia'] ? $material['stok'].' '.$material['satuan_jual'] : '—' }}</td>
                        <td><span class="material-status material-status-{{ $material['status_stok'] === 'cukup' ? 'ok' : ($material['status_stok'] === 'kurang' ? 'low' : 'missing') }}">{{ ucfirst($material['status_stok']) }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="material-total"><span>Total estimasi</span><strong>Rp{{ number_format((float) $calculation['total'], 0, ',', '.') }}</strong></div>
@endif
