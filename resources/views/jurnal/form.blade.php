@extends('layouts.app')

@section('title', ($journal ? 'Ubah jurnal' : 'Tambah jurnal').' | GudangIn')

@section('content')
    @php
        $rows = array_values(old('details', $journal
            ? $journal->details->map(fn ($detail) => [
                'kode_akun' => $detail->kode_akun,
                'debit' => $detail->debit,
                'kredit' => $detail->kredit,
                'keterangan' => $detail->keterangan,
            ])->all()
            : [
                ['kode_akun' => '', 'debit' => '0.00', 'kredit' => '0.00', 'keterangan' => ''],
                ['kode_akun' => '', 'debit' => '0.00', 'kredit' => '0.00', 'keterangan' => ''],
            ]));
    @endphp

    <section class="page-heading">
        <div>
            <p class="eyebrow">Keuangan</p>
            <h1>{{ $journal ? 'Ubah jurnal draft' : 'Tambah jurnal manual' }}</h1>
            <p class="lead">Jurnal tersimpan sebagai draft. Total debit dan kredit diperiksa saat diposting.</p>
        </div>
    </section>

    @if ($errors->any())
        <div class="notice notice-error page-notice">{{ $errors->first() }}</div>
    @endif

    <section class="form-panel master-form-panel">
        <form
            method="POST"
            action="{{ $journal ? route($routePrefix.'.update', $journal) : route($routePrefix.'.store') }}"
            class="stack-form"
        >
            @csrf
            @if ($journal)
                @method('PUT')
            @endif

            <label for="tanggal_jurnal">Tanggal jurnal</label>
            <input id="tanggal_jurnal" name="tanggal_jurnal" type="date" value="{{ old('tanggal_jurnal', $journal?->tanggal_jurnal?->toDateString() ?? today()->toDateString()) }}" required>

            <label for="keterangan">Keterangan</label>
            <textarea id="keterangan" name="keterangan" rows="3" maxlength="2000" required>{{ old('keterangan', $journal?->keterangan) }}</textarea>

            <div class="table-scroll">
                <table id="journal-detail-table">
                    <thead>
                        <tr>
                            <th>Akun aktif</th>
                            <th>Debit</th>
                            <th>Kredit</th>
                            <th>Keterangan baris</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody id="journal-detail-rows">
                        @foreach ($rows as $index => $row)
                            <tr class="journal-detail-row">
                                <td>
                                    <select name="details[{{ $index }}][kode_akun]" required>
                                        <option value="">Pilih akun</option>
                                        @foreach ($accounts as $account)
                                            <option value="{{ $account->kode_akun }}" @selected(($row['kode_akun'] ?? '') === $account->kode_akun)>
                                                {{ $account->kode_akun }} — {{ $account->nama_akun }}
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                                <td><input name="details[{{ $index }}][debit]" type="number" min="0" step="0.01" value="{{ $row['debit'] ?? '0.00' }}" required></td>
                                <td><input name="details[{{ $index }}][kredit]" type="number" min="0" step="0.01" value="{{ $row['kredit'] ?? '0.00' }}" required></td>
                                <td><input name="details[{{ $index }}][keterangan]" type="text" maxlength="500" value="{{ $row['keterangan'] ?? '' }}"></td>
                                <td><button class="button button-secondary remove-journal-row" type="button">Hapus baris</button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <button class="button button-secondary" id="add-journal-row" type="button">Tambah baris akun</button>

            <div class="form-actions">
                <a class="button button-secondary" href="{{ route($routePrefix.'.index') }}">Batal</a>
                <button class="button button-primary" type="submit">Simpan draft</button>
            </div>
        </form>
    </section>

    <template id="journal-detail-template">
        <tr class="journal-detail-row">
            <td>
                <select name="details[__INDEX__][kode_akun]" required>
                    <option value="">Pilih akun</option>
                    @foreach ($accounts as $account)
                        <option value="{{ $account->kode_akun }}">{{ $account->kode_akun }} — {{ $account->nama_akun }}</option>
                    @endforeach
                </select>
            </td>
            <td><input name="details[__INDEX__][debit]" type="number" min="0" step="0.01" value="0.00" required></td>
            <td><input name="details[__INDEX__][kredit]" type="number" min="0" step="0.01" value="0.00" required></td>
            <td><input name="details[__INDEX__][keterangan]" type="text" maxlength="500"></td>
            <td><button class="button button-secondary remove-journal-row" type="button">Hapus baris</button></td>
        </tr>
    </template>
@endsection

@push('scripts')
    <script>
        (() => {
            const rows = document.getElementById('journal-detail-rows');
            const template = document.getElementById('journal-detail-template');
            const addButton = document.getElementById('add-journal-row');
            let nextIndex = rows.querySelectorAll('.journal-detail-row').length;

            addButton.addEventListener('click', () => {
                rows.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', String(nextIndex)));
                nextIndex += 1;
            });

            rows.addEventListener('click', (event) => {
                const button = event.target.closest('.remove-journal-row');
                if (!button || rows.querySelectorAll('.journal-detail-row').length <= 2) {
                    return;
                }

                button.closest('.journal-detail-row').remove();
            });
        })();
    </script>
@endpush
