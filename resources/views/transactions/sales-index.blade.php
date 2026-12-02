@extends('layouts.app')

@section('title', 'Riwayat transaksi | GudangIn')

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow">Kasir</p>
            <h1>Riwayat transaksi</h1>
            <p class="lead">Lihat kembali transaksi penjualan dan pembelian yang sudah tersimpan.</p>
        </div>
        <a class="button button-primary" href="{{ route('employee.penjualan.index') }}">Kembali ke kasir</a>
    </section>

    @if (session('status'))
        <div class="notice notice-success page-notice">{{ session('status') }}</div>
    @endif
    <section class="table-panel">
        <div class="table-scroll">
            <table>
                <thead><tr><th>Tanggal</th><th>ID</th><th>Sumber</th><th>Kategori</th><th>Pelanggan / supplier</th><th>Pegawai</th><th>Total</th><th class="actions-heading">Aksi</th></tr></thead>
                <tbody>
                    @forelse ($transactions as $transaction)
                        <tr>
                            <td>{{ \Illuminate\Support\Carbon::parse($transaction->transaction_date)->format('d/m/Y') }}</td>
                            <td>{{ $transaction->transaction_id }}</td>
                            <td><span class="status-badge">{{ $transaction->source }}</span></td>
                            <td><span class="status-badge">{{ $transaction->transaction_type === 'pembelian' ? 'Pembelian' : 'Penjualan' }}</span></td>
                            <td>{{ $transaction->counterpart }}</td>
                            <td>{{ $transaction->employee_name }}</td>
                            <td>Rp {{ number_format((float) $transaction->total, 0, ',', '.') }}</td>
                            <td class="row-actions">
                                <a class="text-link" href="{{ route($transaction->transaction_type === 'pembelian' ? 'employee.pembelian.show' : 'employee.penjualan.show', $transaction->transaction_id) }}">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="empty-cell" colspan="8">Belum ada transaksi penjualan atau pembelian.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination-wrap">{{ $transactions->links() }}</div>
    </section>
@endsection
