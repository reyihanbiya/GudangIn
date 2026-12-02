@extends('layouts.app')

@section('title', 'Persediaan | GudangIn')

@section('content')
    <section class="page-heading inventory-heading">
        <div>
            <p class="eyebrow">Data operasional</p>
            <h1>Persediaan</h1>
            <p class="lead">Kelola barang, harga jual, satuan ukur, dan stok yang tersedia.</p>
        </div>
        <a class="button button-primary" href="{{ route('employee.persediaan.create') }}">Tambah barang</a>
    </section>

    @if (session('status'))
        <div class="notice notice-success page-notice">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="notice notice-error page-notice">{{ $errors->first() }}</div>
    @endif

    <section class="inventory-stats" aria-label="Ringkasan persediaan">
        <article class="inventory-stat-card">
            <span class="inventory-stat-icon" aria-hidden="true">▦</span>
            <p>Total barang</p>
            <strong>{{ number_format($totalItems, 0, ',', '.') }}</strong>
            <span>Jenis barang terdaftar</span>
        </article>
        <a
            class="inventory-stat-card inventory-stat-link inventory-stat-warning {{ $stockStatus === 'empty' ? 'active' : '' }}"
            href="{{ route('employee.persediaan.index', array_filter(['search' => $search, 'category' => $category, 'stock_status' => 'empty'], fn ($value) => $value !== null && $value !== '')) }}"
            @if ($stockStatus === 'empty') aria-current="page" @endif
        >
            <span class="inventory-stat-icon" aria-hidden="true">!</span>
            <p>Stok habis</p>
            <strong>{{ number_format($outOfStockItems, 0, ',', '.') }}</strong>
            <span>Lihat barang yang stoknya habis</span>
        </a>
        <a
            class="inventory-stat-card inventory-stat-link {{ $stockStatus === 'low' ? 'active' : '' }}"
            href="{{ route('employee.persediaan.index', array_filter(['search' => $search, 'category' => $category, 'stock_status' => 'low'], fn ($value) => $value !== null && $value !== '')) }}"
            @if ($stockStatus === 'low') aria-current="page" @endif
        >
            <span class="inventory-stat-icon" aria-hidden="true">↓</span>
            <p>Stok menipis</p>
            <strong>{{ number_format($lowStockItems, 0, ',', '.') }}</strong>
            <span>Lihat barang di bawah stok minimum</span>
        </a>
    </section>

    <section class="table-panel inventory-panel">
        <form method="GET" class="inventory-search-form">
            <label class="sr-only" for="search">Cari persediaan</label>
            @if ($category)
                <input type="hidden" name="category" value="{{ $category }}">
            @endif
            @if ($stockStatus)
                <input type="hidden" name="stock_status" value="{{ $stockStatus }}">
            @endif
            <input id="search" name="search" type="search" value="{{ $search }}" placeholder="Cari nama atau kode barang...">
            <button class="button button-secondary" type="submit">Cari</button>
            @if ($search || $category || $stockStatus)
                <a class="text-link" href="{{ route('employee.persediaan.index') }}">Reset</a>
            @endif
        </form>

        <nav class="inventory-categories" aria-label="Filter kategori barang">
            <a class="inventory-category-button {{ $category ? '' : 'active' }}" href="{{ route('employee.persediaan.index', array_filter(['search' => $search, 'stock_status' => $stockStatus])) }}">Semua</a>
            @foreach ($categories as $itemCategory)
                <a
                    class="inventory-category-button {{ $category === $itemCategory ? 'active' : '' }}"
                    href="{{ route('employee.persediaan.index', array_filter(['search' => $search, 'category' => $itemCategory, 'stock_status' => $stockStatus])) }}"
                    @if ($category === $itemCategory) aria-current="true" @endif
                >{{ $itemCategory }}</a>
            @endforeach
        </nav>

        <div class="table-scroll">
            <table class="inventory-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama barang</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Stok</th>
                        <th>Status</th>
                        <th class="actions-heading">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            <td class="inventory-code">{{ $row->id_persediaan }}</td>
                            <td class="inventory-name">{{ $row->nama_barang }}</td>
                            <td>{{ $row->kategori_barang ?: '—' }}</td>
                            <td>{{ $row->harga_jual_format }}</td>
                            <td class="inventory-stock">{{ $row->stok_dengan_satuan }}</td>
                            <td>
                                @if ((float) $row->stok <= 0)
                                    <span class="inventory-status inventory-status-empty">Habis</span>
                                @elseif ((float) $row->stok_minimum > 0 && (float) $row->stok < (float) $row->stok_minimum)
                                    <span class="inventory-status inventory-status-menipis">Menipis</span>
                                @else
                                    <span class="inventory-status inventory-status-available">Tersedia</span>
                                @endif
                            </td>
                            <td class="row-actions">
                                <a class="text-link" href="{{ route('employee.persediaan.edit', $row) }}">Ubah</a>
                                <form method="POST" action="{{ route('employee.persediaan.destroy', $row) }}" onsubmit="return confirm('Hapus data ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="text-button text-danger" type="submit">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="empty-cell" colspan="7">Belum ada barang yang cocok dengan filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="pagination-wrap">{{ $rows->links() }}</div>
    </section>
@endsection
