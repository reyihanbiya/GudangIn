@extends('layouts.app')

@section('title', 'Jurnal Umum | GudangIn')

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow">Keuangan</p>
            <h1>Jurnal Umum</h1>
            <p class="lead">Tinjau jurnal manual dan jurnal transaksi yang sudah tercatat.</p>
        </div>
        <a class="button button-primary" href="{{ route($routePrefix.'.create') }}">Tambah jurnal</a>
    </section>

    @if (session('status'))
        <div class="notice notice-success page-notice">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="notice notice-error page-notice">{{ $errors->first() }}</div>
    @endif

    <section class="table-panel">
        <form method="GET" class="search-form">
            <label class="sr-only" for="journal-search">Cari jurnal</label>
            <input id="journal-search" name="search" type="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cari nomor atau keterangan...">
            <label class="sr-only" for="journal-from">Dari tanggal</label>
            <input id="journal-from" name="from" type="date" value="{{ $filters['from'] ?? '' }}">
            <label class="sr-only" for="journal-to">Sampai tanggal</label>
            <input id="journal-to" name="to" type="date" value="{{ $filters['to'] ?? '' }}">
            <select name="source" aria-label="Filter sumber jurnal">
                <option value="all" @selected($source === 'all')>Semua sumber</option>
                <option value="manual" @selected($source === 'manual')>Manual</option>
                <option value="pembelian" @selected($source === 'pembelian')>Pembelian</option>
                <option value="penjualan" @selected($source === 'penjualan')>Penjualan</option>
                <option value="legacy" @selected($source === 'legacy')>Data lama</option>
            </select>
            <select name="status" aria-label="Filter status jurnal">
                <option value="all" @selected($status === 'all')>Semua status</option>
                <option value="DRAFT" @selected($status === 'DRAFT')>Draft</option>
                <option value="POSTED" @selected($status === 'POSTED')>Posted</option>
            </select>
            <button class="button button-secondary" type="submit">Terapkan</button>
        </form>

        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Nomor jurnal</th>
                        <th>Tanggal</th>
                        <th>Keterangan</th>
                        <th>Sumber</th>
                        <th>Total debit</th>
                        <th>Total kredit</th>
                        <th>Status</th>
                        <th class="actions-heading">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($journals as $journal)
                        <tr>
                            <td>{{ $journal->nomor_jurnal }}</td>
                            <td>{{ $journal->tanggal_jurnal->format('d/m/Y') }}</td>
                            <td>{{ $journal->keterangan }}</td>
                            <td>{{ ucfirst($journal->sumber_transaksi) }}</td>
                            <td>Rp {{ number_format((float) $journal->total_debit, 2, ',', '.') }}</td>
                            <td>Rp {{ number_format((float) $journal->total_kredit, 2, ',', '.') }}</td>
                            <td><span class="status-badge">{{ $journal->status_jurnal }}</span></td>
                            <td class="row-actions">
                                <a class="text-link" href="{{ route($routePrefix.'.show', $journal) }}">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="empty-cell" colspan="8">Belum ada jurnal yang cocok dengan filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination-wrap">{{ $journals->links() }}</div>
    </section>
@endsection
