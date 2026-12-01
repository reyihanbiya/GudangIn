@push('styles')
    @livewireStyles
@endpush

@push('scripts')
    @livewireScripts
@endpush

@section('title', 'Rekomendasi Material')

<section class="customer-material-page">
    <a class="customer-material-back" href="{{ route('customer.explore') }}">← Kembali ke katalog</a>

    <header class="customer-material-heading">
        <span class="eyebrow">PERENCANAAN PROYEK</span>
        <h1>Rekomendasi Material</h1>
        <p>Perkirakan kebutuhan bahan bangunan sebelum mulai belanja.</p>
    </header>

    <div class="customer-material-notice">
        Hasil kalkulasi adalah estimasi awal berdasarkan asumsi koefisien dan kemasan. Verifikasi ukuran barang serta kebutuhan aktual; hasil ini bukan desain struktur atau RAB final.
    </div>

    @if ($jobs->isEmpty())
        <div class="customer-material-notice">
            Rekomendasi material belum memiliki jenis pengerjaan aktif. Silakan coba kembali nanti.
        </div>
    @else
        <section class="customer-material-card" aria-labelledby="customer-material-work-heading">
            <div class="customer-material-card-heading">
                <div>
                    <span class="customer-material-step">LANGKAH 1</span>
                    <h2 id="customer-material-work-heading">Rencana Pengerjaan</h2>
                </div>
                <span class="customer-material-icon" aria-hidden="true">⌁</span>
            </div>

            <div class="customer-material-work-list">
                @foreach ($works as $index => $work)
                    @php($selectedJob = $jobs->firstWhere('id', $work['jenis_pekerjaan_id'] ?? null))
                    <article class="customer-material-work" wire:key="customer-material-work-{{ $index }}">
                        <div class="customer-material-work-heading">
                            <strong>Pekerjaan {{ $index + 1 }}</strong>
                            @if (count($works) > 1)
                                <button type="button" class="customer-material-remove" wire:click="removeWork({{ $index }})">
                                    Hapus
                                </button>
                            @endif
                        </div>

                        <label>
                            <span>Jenis Pengerjaan</span>
                            <select wire:model.live="works.{{ $index }}.jenis_pekerjaan_id">
                                <option value="">Pilih Pengerjaan</option>
                                @foreach ($jobs as $job)
                                    <option value="{{ $job->id }}">{{ $job->nama }}</option>
                                @endforeach
                            </select>
                            @error("works.{$index}.jenis_pekerjaan_id")
                                <small class="customer-material-error">{{ $message }}</small>
                            @enderror
                        </label>

                        <label>
                            <span>
                                {{ $selectedJob?->butuh_tebal
                                    ? 'Luas lantai (m²)'
                                    : ($selectedJob ? 'Luas / volume ('.$selectedJob->satuan_volume.')' : 'Luas / volume pekerjaan') }}
                            </span>
                            <input
                                type="number"
                                min="0.001"
                                max="10000"
                                step="0.001"
                                wire:model.live="works.{{ $index }}.volume_input"
                                placeholder="Contoh: 20"
                            >
                            @error("works.{$index}.volume_input")
                                <small class="customer-material-error">{{ $message }}</small>
                            @enderror
                        </label>

                        @if ($selectedJob?->butuh_tebal)
                            <label>
                                <span>Tebal cor (cm)</span>
                                <input
                                    type="number"
                                    min="0.1"
                                    max="100"
                                    step="0.1"
                                    wire:model.live="works.{{ $index }}.tebal_cm"
                                    placeholder="Contoh: 10"
                                >
                                @error("works.{$index}.tebal_cm")
                                    <small class="customer-material-error">{{ $message }}</small>
                                @enderror
                            </label>
                        @endif

                        @if ($selectedJob?->butuh_lapis)
                            <label>
                                <span>Jumlah lapis finishing</span>
                                <input
                                    type="number"
                                    min="1"
                                    max="10"
                                    step="1"
                                    wire:model.live="works.{{ $index }}.jumlah_lapis"
                                >
                                @error("works.{$index}.jumlah_lapis")
                                    <small class="customer-material-error">{{ $message }}</small>
                                @enderror
                            </label>
                        @endif
                    </article>
                @endforeach
            </div>

            @error('works')
                <small class="customer-material-error">{{ $message }}</small>
            @enderror

            <button type="button" class="customer-material-add-work" wire:click="addWork">
                <span aria-hidden="true">+</span> Tambah pekerjaan
            </button>

            <button
                type="button"
                class="customer-material-calculate"
                wire:click="calculate"
                wire:loading.attr="disabled"
                wire:target="calculate"
            >
                <span wire:loading.remove wire:target="calculate">Hitung kebutuhan material</span>
                <span wire:loading wire:target="calculate">Menghitung...</span>
            </button>
        </section>
    @endif

    @if ($calculation !== [])
        @php($hasUnavailableMaterial = collect($calculation['materials'])->contains(fn ($material) => ! $material['tersedia'] || ! $material['harga_tersedia'] || $material['status_stok'] === 'kurang'))
        <section class="customer-material-results" aria-labelledby="customer-material-results-heading">
            <div class="customer-material-results-heading">
                <span class="customer-material-step">LANGKAH 2</span>
                <h2 id="customer-material-results-heading">Perkiraan kebutuhan</h2>
                <p>Jumlah jual dibulatkan mengikuti satuan dan kemasan barang.</p>
            </div>

            @if ($hasUnavailableMaterial)
                <div class="customer-material-notice">
                    Sebagian material belum tersedia, belum memiliki harga, atau stoknya kurang. Periksa status sebelum menambahkan ke keranjang.
                </div>
            @endif

            <div class="customer-material-results-list">
                @foreach ($calculation['materials'] as $material)
                    <article class="customer-material-result">
                        <div class="customer-material-result-top">
                            <div>
                                <h3>{{ $material['barang']?->nama_barang ?? $material['nama_material'] }}</h3>
                                <span class="customer-material-technical">
                                    Kebutuhan teknis:
                                    {{ $material['jumlah_hitung'] === null
                                        ? 'secukupnya'
                                        : \App\Support\QuantityFormatter::format((float) $material['jumlah_hitung']) }}
                                    {{ $material['satuan_koefisien'] }}
                                </span>
                            </div>
                            <span class="customer-material-status customer-material-status-{{ ! $material['tersedia'] || ! $material['harga_tersedia'] ? 'missing' : ($material['status_stok'] === 'kurang' ? 'low' : 'ready') }}">
                                @if (! $material['tersedia'])
                                    Belum di katalog
                                @elseif (! $material['harga_tersedia'])
                                    Harga belum tersedia
                                @elseif ($material['status_stok'] === 'kurang')
                                    Stok kurang
                                @else
                                    Siap
                                @endif
                            </span>
                        </div>

                        <div class="customer-material-result-details">
                            <span>
                                Jumlah jual
                                <strong>
                                    {{ $material['tersedia']
                                        ? \App\Support\QuantityFormatter::format((float) $material['jumlah_dibulatkan']).' '.$material['satuan_jual']
                                        : 'Belum tersedia' }}
                                </strong>
                            </span>
                            <span>
                                Harga satuan
                                <strong>
                                    {{ $material['harga_tersedia']
                                        ? 'Rp'.number_format((float) $material['harga_satuan'], 0, ',', '.').' / '.$material['satuan_jual']
                                        : '—' }}
                                </strong>
                            </span>
                            <span>
                                Stok saat ini
                                <strong>
                                    {{ $material['tersedia']
                                        ? \App\Support\QuantityFormatter::format((float) $material['stok']).' '.$material['satuan_jual']
                                        : '—' }}
                                </strong>
                            </span>
                        </div>

                        @if ($material['tersedia'] && $material['harga_tersedia'])
                            <div class="customer-material-subtotal">
                                <span>Subtotal estimasi</span>
                                <strong>Rp{{ number_format((float) $material['subtotal'], 0, ',', '.') }}</strong>
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>

            <div class="customer-material-total">
                <span>Total estimasi produk katalog</span>
                <strong>Rp{{ number_format((float) $calculation['total'], 0, ',', '.') }}</strong>
            </div>
            <p class="customer-material-disclaimer">
                Estimasi mengikuti koefisien yang tersedia dan tidak menggantikan perhitungan tenaga ahli. Material tanpa produk katalog tidak termasuk dalam total.
            </p>

            @error('cart')
                <div class="customer-material-notice error">{{ $message }}</div>
            @enderror

            <button
                type="button"
                class="customer-material-add-cart"
                wire:click="addToCart"
                wire:loading.attr="disabled"
                wire:target="addToCart"
            >
                <span wire:loading.remove wire:target="addToCart">Tambahkan material tersedia ke keranjang</span>
                <span wire:loading wire:target="addToCart">Memeriksa stok...</span>
            </button>
        </section>
    @endif
</section>
