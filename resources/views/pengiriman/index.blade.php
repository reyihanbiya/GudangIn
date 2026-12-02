@extends('layouts.app')

@section('title', 'Pengiriman | GudangIn')

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow">Transaksi</p>
            <h1>Pengiriman</h1>
            <p class="lead">Setiap transaksi penjualan memiliki ID pengiriman dan surat jalan sendiri.</p>
        </div>
    </section>

    @if (session('status'))
        <div class="notice notice-success page-notice">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="notice notice-error page-notice">{{ $errors->first() }}</div>
    @endif

    <section class="table-panel">
        <form method="GET" class="search-form">
            <label class="sr-only" for="search">Cari pengiriman</label>
            <input id="search" name="search" type="search" value="{{ $search }}" placeholder="Cari ID atau nama pelanggan...">
            <button class="button button-secondary" type="submit">Cari</button>
            @if ($search)
                <a class="text-link" href="{{ url()->current() }}">Hapus pencarian</a>
            @endif
        </form>

        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>ID Pengiriman</th>
                        <th>ID Transaksi</th>
                        <th>Pelanggan</th>
                        <th>Status</th>
                        <th style="width:110px;text-align:center">Surat Jalan</th>
                        <th class="actions-heading" style="width:110px;min-width:100px;text-align:center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($transactions as $transaction)
                        <tr>
                            <td>{{ \Illuminate\Support\Carbon::parse($transaction->tanggal)->format('d/m/Y') }}</td>
                            <td>{{ $transaction->id_pengiriman ?? '—' }}</td>
                            <td>{{ $transaction->id_penjualan }}</td>
                            <td>{{ $transaction->pelanggan?->nama_pelanggan ?? '—' }}</td>
                            <td>
                                <span
                                    class="status-badge {{ $transaction->surat_jalan_dicetak_at ? 'status-success' : '' }}"
                                    style="{{ $transaction->surat_jalan_dicetak_at ? 'color:#1f6b3a;background:#dff3e5' : '' }}"
                                    data-delivery-status
                                >
                                    {{ $transaction->surat_jalan_dicetak_at ? 'Sudah dikirim' : 'Siap dikirim' }}
                                </span>
                            </td>
                            <td style="width:110px">
                                <div class="row-actions" style="justify-content:center;gap:8px">
                                    <a
                                        class="action-icon action-view"
                                        style="color:#315f8a"
                                        href="{{ route('employee.penjualan.delivery-note.preview', $transaction) }}"
                                        target="_blank"
                                        rel="noopener"
                                        aria-label="Lihat surat jalan"
                                        title="Lihat surat jalan"
                                    >
                                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6-10-6-10-6Z"/>
                                            <circle cx="12" cy="12" r="2.5"/>
                                        </svg>
                                    </a>
                                    <form
                                        method="POST"
                                        action="{{ route('employee.pengiriman.print', $transaction) }}"
                                        data-delivery-note-print
                                        data-delivery-note-id="{{ $transaction->id_pengiriman ?: $transaction->id_penjualan }}"
                                    >
                                        @csrf
                                        <button class="action-icon action-print" style="color:#764c2d" type="submit" aria-label="Unduh surat jalan" title="Unduh surat jalan">
                                            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M12 3v12m0 0 4-4m-4 4-4-4M5 18v3h14v-3"/>
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                            <td style="width:110px">
                                <div class="row-actions" style="justify-content:center;gap:8px">
                                    <a class="action-icon action-edit" style="width:32px;height:32px;display:inline-flex;align-items:center;justify-content:center;padding:0;border:0;border-radius:7px;background:transparent;color:#23824a;text-decoration:none" href="{{ route('employee.pengiriman.edit', $transaction) }}" aria-label="Ubah transaksi" title="Ubah transaksi">
                                        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="#23824a" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="m16 4 4 4M4 20l4-.8L19 8a2.1 2.1 0 0 0-3-3L5 16z" />
                                        </svg>
                                    </a>
                                    <form method="POST" action="{{ route('employee.pengiriman.destroy', $transaction) }}" onsubmit="return confirm('Hapus transaksi ini? Stok barang akan dikembalikan.')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="action-icon action-delete" style="width:32px;height:32px;display:inline-flex;align-items:center;justify-content:center;padding:0;border:0;border-radius:7px;background:transparent;color:#a13d31;cursor:pointer" type="submit" aria-label="Hapus transaksi" title="Hapus transaksi">
                                            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="#a13d31" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M3 6h18M8 6V4h8v2m-11 0 1 15h12l1-15M10 11v6M14 11v6" />
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="empty-cell" colspan="7">Belum ada transaksi untuk dikirim.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination-wrap">{{ $transactions->links() }}</div>
    </section>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-delivery-note-print]').forEach((form) => {
            form.addEventListener('submit', async (event) => {
                event.preventDefault();

                const button = form.querySelector('button[type="submit"]');
                button.disabled = true;

                try {
                    const response = await fetch(form.action, {
                        method: 'POST',
                        body: new FormData(form),
                        credentials: 'same-origin',
                        headers: { Accept: 'application/pdf' },
                    });
                    const contentType = response.headers.get('content-type') || '';

                    if (!response.ok || !contentType.includes('application/pdf')) {
                        throw new Error('Gagal membuat surat jalan.');
                    }

                    const pdfUrl = URL.createObjectURL(await response.blob());
                    const downloadLink = document.createElement('a');
                    downloadLink.href = pdfUrl;
                    downloadLink.download = `surat-jalan-${form.dataset.deliveryNoteId}.pdf`;
                    document.body.append(downloadLink);
                    downloadLink.click();
                    downloadLink.remove();
                    window.setTimeout(() => URL.revokeObjectURL(pdfUrl), 1000);
                    const statusBadge = form.closest('tr').querySelector('[data-delivery-status]');
                    statusBadge.textContent = 'Sudah dikirim';
                    statusBadge.classList.add('status-success');
                    statusBadge.style.color = '#1f6b3a';
                    statusBadge.style.backgroundColor = '#dff3e5';
                } catch (error) {
                    window.alert(error.message || 'Gagal mencetak surat jalan. Silakan coba lagi.');
                } finally {
                    button.disabled = false;
                }
            });
        });
    </script>
@endpush
