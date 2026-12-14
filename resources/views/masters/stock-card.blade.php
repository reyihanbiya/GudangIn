@extends('layouts.app')

@section('title', 'Kartu stok '.$persediaan->nama_barang.' | GudangIn')

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow">Persediaan</p>
            <h1>Kartu stok: {{ $persediaan->nama_barang }}</h1>
            <p class="lead">
                Stok saat ini:
                {{ rtrim(rtrim(number_format((float) $persediaan->stok, 3, '.', ''), '0'), '.') }}
                {{ $persediaan->satuan }}
            </p>
        </div>
        <a class="button button-secondary" href="{{ route('employee.persediaan.index') }}">Kembali ke persediaan</a>
    </section>

    <section class="table-panel">
        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Jenis transaksi</th>
                        <th>Referensi</th>
                        <th>Barang masuk</th>
                        <th>Barang keluar</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($movements as $movement)
                        <tr>
                            <td>{{ \Illuminate\Support\Carbon::parse($movement->tanggal)->format('d/m/Y') }}</td>
                            <td>{{ $movement->keterangan }}</td>
                            <td>
                                <a class="text-link" href="{{ route(
                                    $movement->keterangan === 'Pembelian'
                                        ? 'employee.pembelian.show'
                                        : 'employee.penjualan.show',
                                    $movement->id_transaksi
                                ) }}">
                                    {{ $movement->id_transaksi }}
                                </a>
                            </td>
                            <td>{{ rtrim(rtrim(number_format((float) $movement->masuk, 3, '.', ''), '0'), '.') }} {{ $movement->satuan }}</td>
                            <td>{{ rtrim(rtrim(number_format((float) $movement->keluar, 3, '.', ''), '0'), '.') }} {{ $movement->satuan }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td class="empty-cell" colspan="5">Belum ada riwayat pergerakan stok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination-wrap">{{ $movements->links() }}</div>
    </section>
@endsection
