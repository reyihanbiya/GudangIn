@extends('layouts.app')

@section('title', 'Daftar Akun | GudangIn')

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow">Keuangan</p>
            <h1>Daftar Akun (COA)</h1>
            <p class="lead">Kelola akun yang dapat digunakan pada pencatatan keuangan.</p>
        </div>
        <a class="button button-primary" href="{{ route(request()->routeIs('owner.*') ? 'owner.coa.create' : 'employee.coa.create') }}">Tambah akun</a>
    </section>

    @if (session('status'))
        <div class="notice notice-success page-notice">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="notice notice-error page-notice">{{ $errors->first() }}</div>
    @endif

    <section class="table-panel">
        <form method="GET" class="search-form">
            <label class="sr-only" for="search">Cari akun</label>
            <input id="search" name="search" type="search" value="{{ $search }}" placeholder="Cari kode atau nama akun...">
            <label class="sr-only" for="status">Status akun</label>
            <select id="status" name="status">
                <option value="all" @selected($status === 'all')>Semua status</option>
                <option value="active" @selected($status === 'active')>Aktif</option>
                <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
            </select>
            <button class="button button-secondary" type="submit">Terapkan</button>
        </form>

        <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th>Kode akun</th>
                        <th>Nama akun</th>
                        <th>Jenis akun</th>
                        <th>Posisi normal</th>
                        <th>Pemetaan jurnal</th>
                        <th>Status</th>
                        <th class="actions-heading">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($accounts as $account)
                        <tr>
                            <td>{{ $account->kode_akun }}</td>
                            <td>{{ $account->nama_akun }}</td>
                            <td>{{ $account->jenis_akun }}</td>
                            <td>{{ $account->posisi_normal }}</td>
                            <td>{{ \App\Models\Coa::INTEGRATION_ROLES[$account->peran_integrasi] ?? '—' }}</td>
                            <td>
                                <span class="status-badge">{{ $account->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                            </td>
                            <td class="row-actions">
                                <a class="text-link" href="{{ route(request()->routeIs('owner.*') ? 'owner.coa.edit' : 'employee.coa.edit', $account) }}">Ubah</a>
                                <form method="POST" action="{{ route(request()->routeIs('owner.*') ? 'owner.coa.status' : 'employee.coa.status', $account) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button class="button button-secondary" type="submit">
                                        {{ $account->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="empty-cell" colspan="7">Belum ada akun COA.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination-wrap">{{ $accounts->links() }}</div>
    </section>
@endsection
