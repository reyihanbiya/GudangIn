@extends('layouts.app')

@section('title', $journal->nomor_jurnal.' | Jurnal Umum')

@section('content')
    <div class="journal-detail-page">
        <section class="page-heading journal-detail-heading">
            <div>
                <p class="eyebrow">Keuangan / Jurnal Umum</p>
                <h1>{{ $journal->nomor_jurnal }}</h1>
                <p class="lead">{{ $journal->keterangan }}</p>
            </div>
            <div class="form-actions journal-detail-actions">
                <a class="button button-secondary" href="{{ route($routePrefix.'.index') }}">Kembali</a>
                @if ($journal->status_jurnal === \App\Models\JurnalUmum::STATUS_DRAFT && $journal->sumber_transaksi === 'manual')
                    <a class="button button-secondary" href="{{ route($routePrefix.'.edit', $journal) }}">Ubah draft</a>
                    <form method="POST" action="{{ route($routePrefix.'.post', $journal) }}">
                        @csrf
                        @method('PATCH')
                        <button class="button button-primary" type="submit">Posting jurnal</button>
                    </form>
                @elseif ($journal->status_jurnal === \App\Models\JurnalUmum::STATUS_POSTED)
                    <form method="POST" action="{{ route($routePrefix.'.reverse', $journal) }}" onsubmit="return confirm('Buat jurnal pembalik untuk jurnal ini?')">
                        @csrf
                        <button class="button button-secondary" type="submit">Buat jurnal pembalik</button>
                    </form>
                @endif
            </div>
        </section>

        @if (session('status'))
            <div class="notice notice-success page-notice">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="notice notice-error page-notice">{{ $errors->first() }}</div>
        @endif

        @if ($journal->sumber_transaksi === 'legacy')
            <div class="notice notice-error page-notice">
                Jurnal format lama dipertahankan sebagai draft untuk ditinjau. Buat jurnal manual baru untuk menggantikan transaksi lama yang belum lengkap.
            </div>
        @endif

        <section class="journal-detail-summary" aria-label="Informasi jurnal">
            <dl class="journal-detail-grid">
                <div class="journal-detail-card">
                    <dt>Tanggal</dt>
                    <dd>{{ $journal->tanggal_jurnal->format('d/m/Y') }}</dd>
                </div>
                <div class="journal-detail-card">
                    <dt>Sumber</dt>
                    <dd>{{ ucfirst($journal->sumber_transaksi) }}</dd>
                </div>
                <div class="journal-detail-card">
                    <dt>Status</dt>
                    <dd>
                        <span @class([
                            'journal-detail-status',
                            'journal-detail-status-posted' => $journal->status_jurnal === \App\Models\JurnalUmum::STATUS_POSTED,
                            'journal-detail-status-draft' => $journal->status_jurnal === \App\Models\JurnalUmum::STATUS_DRAFT,
                        ])>
                            {{ $journal->status_jurnal }}
                        </span>
                    </dd>
                </div>
                <div class="journal-detail-card">
                    <dt>Total debit</dt>
                    <dd>Rp {{ number_format((float) $journal->total_debit, 2, ',', '.') }}</dd>
                </div>
                <div class="journal-detail-card">
                    <dt>Total kredit</dt>
                    <dd>Rp {{ number_format((float) $journal->total_kredit, 2, ',', '.') }}</dd>
                </div>
                @if ($journal->id_pembelian)
                    <div class="journal-detail-card">
                        <dt>Referensi pembelian</dt>
                        <dd>{{ $journal->id_pembelian }}</dd>
                    </div>
                @endif
                @if ($journal->id_penjualan)
                    <div class="journal-detail-card">
                        <dt>Referensi penjualan</dt>
                        <dd>{{ $journal->id_penjualan }}</dd>
                    </div>
                @endif
                @if (! $journal->id_pembelian && ! $journal->id_penjualan)
                    <div class="journal-detail-card">
                        <dt>Referensi transaksi</dt>
                        <dd>Tidak ada</dd>
                    </div>
                @endif
            </dl>
        </section>

        <section class="table-panel journal-detail-lines">
            <div class="journal-detail-section-heading">
                <div>
                    <h2>Rincian akun</h2>
                    <p>Baris debit dan kredit dalam jurnal ini.</p>
                </div>
            </div>
            <div class="table-scroll">
                <table class="journal-detail-table">
                    <thead>
                        <tr>
                            <th>Urutan</th>
                            <th>Kode akun</th>
                            <th>Nama akun</th>
                            <th>Keterangan</th>
                            <th>Debit</th>
                            <th>Kredit</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($journal->details as $detail)
                            <tr>
                                <td>{{ $detail->urutan }}</td>
                                <td>{{ $detail->kode_akun }}</td>
                                <td>{{ $detail->coa?->nama_akun ?? 'Akun tidak ditemukan' }}</td>
                                <td>{{ $detail->keterangan }}</td>
                                <td>Rp {{ number_format((float) $detail->debit, 2, ',', '.') }}</td>
                                <td>Rp {{ number_format((float) $detail->kredit, 2, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td class="empty-cell" colspan="6">Belum ada baris detail.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
