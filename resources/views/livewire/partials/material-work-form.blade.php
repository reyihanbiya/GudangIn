<div class="material-work-list">
    @if ($jobs->isEmpty())
        <div class="material-alert">
            Belum ada jenis pengerjaan aktif. Pemilik dapat menambahkannya melalui menu Pengaturan Koefisien Material,
            atau memuat lima contoh awal dengan perintah seeder kalkulator material.
        </div>
    @endif
    @foreach ($works as $index => $work)
        @php($selectedJob = $jobs->firstWhere('id', $work['jenis_pekerjaan_id'] ?? null))
        <article class="material-work-row">
            <label>
                <span>Jenis Pengerjaan</span>
                <select wire:model.live="works.{{ $index }}.jenis_pekerjaan_id">
                    <option value="">Pilih Pengerjaan</option>
                    @foreach ($jobs as $job)
                        <option value="{{ $job->id }}">{{ $job->nama }}</option>
                    @endforeach
                </select>
                @error("works.{$index}.jenis_pekerjaan_id") <small class="material-error">{{ $message }}</small> @enderror
            </label>
            <label>
                <span>{{ $selectedJob?->butuh_tebal ? 'Luas (m²)' : 'Volume ('.$selectedJob?->satuan_volume.')' }}</span>
                <input type="number" step="0.001" min="0.001" max="10000" wire:model="works.{{ $index }}.volume_input" placeholder="Contoh: 20">
                @error("works.{$index}.volume_input") <small class="material-error">{{ $message }}</small> @enderror
            </label>
            @if ($selectedJob?->butuh_tebal)
                <label>
                    <span>Tebal cor (cm)</span>
                    <input type="number" step="0.1" min="0.1" max="100" wire:model="works.{{ $index }}.tebal_cm" placeholder="Contoh: 10">
                    @error("works.{$index}.tebal_cm") <small class="material-error">{{ $message }}</small> @enderror
                </label>
            @endif
            @if ($selectedJob?->butuh_lapis)
                <label>
                    <span>Jumlah lapis finishing</span>
                    <input type="number" min="1" max="10" wire:model="works.{{ $index }}.jumlah_lapis">
                    @error("works.{$index}.jumlah_lapis") <small class="material-error">{{ $message }}</small> @enderror
                </label>
            @endif
            @if (count($works) > 1)
                <button class="material-link-button" type="button" wire:click="removeWork({{ $index }})">Hapus pekerjaan</button>
            @endif
        </article>
    @endforeach
    @error('works') <small class="material-error">{{ $message }}</small> @enderror
    <button class="material-button material-button-light" type="button" wire:click="addWork">+ Tambah pekerjaan</button>
</div>
