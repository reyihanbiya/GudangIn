@section('title', 'Pengaturan Koefisien Material | GudangIn')

<section class="material-page">
    <header class="material-page-heading">
        <div>
            <p class="material-eyebrow">Khusus pemilik</p>
            <h1>Pengaturan Koefisien Material</h1>
            <p>Petakan koefisien ke barang dan isi konversi satuan jual.</p>
        </div>
        <button class="material-button material-button-primary" type="button" wire:click="save" wire:loading.attr="disabled" wire:target="save">
            <span wire:loading.remove wire:target="save">Simpan perubahan</span>
            <span wire:loading wire:target="save">Menyimpan...</span>
        </button>
    </header>

    @if ($savedMessage !== '') <div class="material-success">{{ $savedMessage }}</div> @endif
    <section class="material-card">
        <h2>Tambah jenis pekerjaan</h2>
        <p>Jenis pekerjaan baru akan muncul di dropdown kalkulator setelah disimpan.</p>
        <div class="material-customer-grid">
            <label>
                <span>Nama pekerjaan</span>
                <input type="text" wire:model="newJob.nama" maxlength="255" placeholder="Contoh: Pasang pagar bata">
                @error('newJob.nama') <small class="material-error">{{ $message }}</small> @enderror
            </label>
            <label>
                <span>Satuan volume</span>
                <select wire:model="newJob.satuan_volume">
                    <option value="m2">m²</option>
                    <option value="m3">m³</option>
                </select>
                @error('newJob.satuan_volume') <small class="material-error">{{ $message }}</small> @enderror
            </label>
            <label>
                <span>Deskripsi</span>
                <input type="text" wire:model="newJob.deskripsi" maxlength="2000">
                @error('newJob.deskripsi') <small class="material-error">{{ $message }}</small> @enderror
            </label>
            <label>
                <span><input type="checkbox" wire:model="newJob.butuh_tebal"> Memerlukan input tebal</span>
            </label>
            <label>
                <span><input type="checkbox" wire:model="newJob.butuh_lapis"> Memerlukan input jumlah lapis</span>
            </label>
        </div>

        <h3>Koefisien material</h3>
        @foreach ($newMaterials as $index => $material)
            <article class="material-work-row" wire:key="new-material-{{ $index }}">
                <label>
                    <span>Nama material</span>
                    <input type="text" wire:model="newMaterials.{{ $index }}.nama_material" maxlength="100" placeholder="Contoh: Semen">
                    @error("newMaterials.{$index}.nama_material") <small class="material-error">{{ $message }}</small> @enderror
                </label>
                <label>
                    <span>Barang katalog (opsional)</span>
                    <select wire:model="newMaterials.{{ $index }}.barang_id">
                        <option value="">Belum tersedia / belum dipetakan</option>
                        @foreach ($products as $product)
                            <option value="{{ $product->id_persediaan }}">{{ $product->nama_barang }} ({{ $product->id_persediaan }})</option>
                        @endforeach
                    </select>
                    @error("newMaterials.{$index}.barang_id") <small class="material-error">{{ $message }}</small> @enderror
                </label>
                <label>
                    <span>Koefisien per satuan volume</span>
                    <input type="number" min="0" max="10000" step="0.000001" wire:model="newMaterials.{{ $index }}.koefisien">
                    @error("newMaterials.{$index}.koefisien") <small class="material-error">{{ $message }}</small> @enderror
                </label>
                <label>
                    <span>Satuan teknis</span>
                    <select wire:model="newMaterials.{{ $index }}.satuan_koefisien">
                        @foreach (['kg', 'm3', 'liter', 'biji', 'm2', 'lembar', 'batang'] as $unit)
                            <option value="{{ $unit }}">{{ $unit }}</option>
                        @endforeach
                    </select>
                    @error("newMaterials.{$index}.satuan_koefisien") <small class="material-error">{{ $message }}</small> @enderror
                </label>
                <label>
                    <span>Susut (%)</span>
                    <input type="number" min="0" max="100" step="0.001" wire:model="newMaterials.{{ $index }}.persen_susut">
                    @error("newMaterials.{$index}.persen_susut") <small class="material-error">{{ $message }}</small> @enderror
                </label>
                <label>
                    <span><input type="checkbox" wire:model="newMaterials.{{ $index }}.per_lapis"> Koefisien per lapis</span>
                </label>
                @if (count($newMaterials) > 1)
                    <button class="material-link-button" type="button" wire:click="removeNewMaterial({{ $index }})">Hapus material</button>
                @endif
            </article>
        @endforeach
        @error('newMaterials') <small class="material-error">{{ $message }}</small> @enderror
        <div class="material-actions material-actions-wrap">
            <button class="material-button material-button-light" type="button" wire:click="addNewMaterial">+ Tambah material</button>
            <button class="material-button material-button-primary" type="button" wire:click="createJob" wire:loading.attr="disabled" wire:target="createJob">
                <span wire:loading.remove wire:target="createJob">Simpan jenis pekerjaan</span>
                <span wire:loading wire:target="createJob">Menyimpan...</span>
            </button>
        </div>
    </section>

    <section class="material-card">
        <div class="material-alert">Data barang baru beserta harga/stoknya adalah contoh demo. Harga, konversi, dan koefisien pekerjaan merupakan asumsi untuk perkiraan awal, bukan acuan desain struktur atau RAB final. Verifikasi harga toko, ukuran kemasan, serta kebutuhan aktual bersama teknisi sebelum digunakan.</div>
        @foreach ($jobs as $job)
            <h2 class="material-job-heading">{{ $job->nama }}</h2>
            <div class="material-table-wrap">
                <table class="material-table material-settings-table">
                    <thead><tr><th>Material</th><th>Barang katalog</th><th>Koefisien</th><th>Satuan teknis</th><th>Susut %</th><th>Isi / satuan jual</th><th>Unit rounding</th></tr></thead>
                    <tbody>
                        @foreach ($rows as $index => $row)
                            @if ($row['job'] === $job->nama)
                                <tr wire:key="material-coefficient-{{ $row['id'] }}">
                                    <td>
                                        <input type="text" wire:model="rows.{{ $index }}.nama_material" aria-label="Nama material">
                                        <small>{{ $row['sumber'] }}</small>
                                    </td>
                                    <td>
                                        <select wire:model="rows.{{ $index }}.barang_id">
                                            <option value="">Barang belum tersedia</option>
                                            @foreach ($products as $product)
                                                <option value="{{ $product->id_persediaan }}">{{ $product->nama_barang }} ({{ $product->id_persediaan }})</option>
                                            @endforeach
                                        </select>
                                        @if (! $row['barang_id'])
                                            <span class="material-badge material-badge-missing">Belum terpetakan</span>
                                        @endif
                                    </td>
                                    <td><input type="number" min="0" step="0.000001" wire:model="rows.{{ $index }}.koefisien"></td>
                                    <td>{{ $row['satuan_koefisien'] }}</td>
                                    <td><input type="number" min="0" max="100" step="0.001" wire:model="rows.{{ $index }}.persen_susut"></td>
                                    <td><input type="number" min="0.000001" step="0.000001" wire:model="rows.{{ $index }}.isi_per_satuan_jual" @disabled(! $row['barang_id'])><small>{{ $row['satuan_jual'] ?: 'pilih barang' }}</small></td>
                                    <td><input type="number" min="0.000001" step="0.000001" wire:model="rows.{{ $index }}.ukuran_minimal_jual" @disabled(! $row['barang_id'])></td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach
        @foreach ($errors->all() as $error)
            <div class="material-error">{{ $error }}</div>
        @endforeach
    </section>
</section>
