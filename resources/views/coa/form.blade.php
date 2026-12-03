@extends('layouts.app')

@section('title', ($coa ? 'Ubah akun' : 'Tambah akun').' | GudangIn')

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow">Keuangan</p>
            <h1>{{ $coa ? 'Ubah akun' : 'Tambah akun' }}</h1>
            <p class="lead">Isi informasi akun COA berikut.</p>
        </div>
    </section>

    <section class="form-panel master-form-panel">
        @if ($errors->any())
            <div class="notice notice-error">{{ $errors->first() }}</div>
        @endif

        <form
            method="POST"
            action="{{ $coa ? route($routePrefix.'.update', $coa) : route($routePrefix.'.store') }}"
            class="stack-form"
        >
            @csrf
            @if ($coa)
                @method('PUT')
            @endif

            <label for="kode_akun">Kode akun</label>
            <input
                id="kode_akun"
                name="kode_akun"
                type="text"
                maxlength="10"
                value="{{ old('kode_akun', $coa?->kode_akun) }}"
                @required(! $coa)
                @readonly($coa)
            >
            @if ($coa)
                <p class="field-help">Kode akun tidak dapat diubah karena menjadi identitas akun.</p>
            @endif

            <label for="nama_akun">Nama akun</label>
            <input
                id="nama_akun"
                name="nama_akun"
                type="text"
                maxlength="100"
                value="{{ old('nama_akun', $coa?->nama_akun) }}"
                required
            >

            <label for="jenis_akun">Jenis akun</label>
            <select id="jenis_akun" name="jenis_akun" required>
                <option value="">Pilih jenis akun</option>
                @foreach ($accountTypes as $type)
                    <option value="{{ $type }}" @selected(old('jenis_akun', $coa?->jenis_akun) === $type)>{{ $type }}</option>
                @endforeach
            </select>

            <label for="posisi_normal">Posisi normal</label>
            <select id="posisi_normal" name="posisi_normal" required>
                <option value="">Pilih posisi normal</option>
                @foreach ($normalBalances as $balance)
                    <option value="{{ $balance }}" @selected(old('posisi_normal', $coa?->posisi_normal) === $balance)>
                        {{ $balance === 'DEBIT' ? 'Debit' : 'Kredit' }}
                    </option>
                @endforeach
            </select>

            <label for="peran_integrasi">Pemetaan jurnal otomatis</label>
            <select id="peran_integrasi" name="peran_integrasi">
                <option value="">Tidak dipetakan</option>
                @foreach ($integrationRoles as $role => $label)
                    <option value="{{ $role }}" @selected(old('peran_integrasi', $coa?->peran_integrasi) === $role)>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
            <p class="field-help">Setiap peran hanya dapat dipetakan ke satu akun.</p>

            <div class="form-actions">
                <a class="button button-secondary" href="{{ route($routePrefix.'.index') }}">Batal</a>
                <button class="button button-primary" type="submit">
                    {{ $coa ? 'Simpan perubahan' : 'Simpan akun' }}
                </button>
            </div>
        </form>
    </section>
@endsection
