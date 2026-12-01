@section('title', 'Rekomendasi Material | GudangIn')

<section class="material-page">
    <header class="material-page-heading">
        <div>
            <p class="material-eyebrow">Perencanaan proyek</p>
            <h1>Rekomendasi Material</h1>
            <p>Hitung kebutuhan material dan siapkan penawaran proyek.</p>
        </div>
    </header>

    <nav class="material-tabs" aria-label="Tab kalkulator material">
        <button type="button" class="{{ $tab === 'hitung' ? 'active' : '' }}" wire:click="$set('tab', 'hitung')">Hitung</button>
        <button type="button" class="{{ $tab === 'penawaran' ? 'active' : '' }}" wire:click="$set('tab', 'penawaran')">Penawaran Tersimpan</button>
    </nav>

    @if ($tab === 'hitung')
        <section class="material-card">
            <h2>Rencana Pengerjaan</h2>
            @include('livewire.partials.material-work-form')
            <div class="material-actions">
                <button class="material-button material-button-primary" type="button" wire:click="calculate" wire:loading.attr="disabled" wire:target="calculate">
                    <span wire:loading.remove wire:target="calculate">Hitung kebutuhan</span>
                    <span wire:loading wire:target="calculate">Menghitung...</span>
                </button>
            </div>
            @include('livewire.partials.material-results')

            @if ($calculation !== [])
                <section class="material-save-panel">
                    <h3>Simpan sebagai penawaran</h3>
                    @include('livewire.partials.material-customer-fields')
                    <div class="material-actions material-actions-wrap">
                        <button class="material-button material-button-primary" type="button" wire:click="saveOffer" wire:loading.attr="disabled" wire:target="saveOffer">
                            <span wire:loading.remove wire:target="saveOffer">Simpan penawaran</span>
                            <span wire:loading wire:target="saveOffer">Menyimpan...</span>
                        </button>
                        @if ($savedOfferId)
                            <a class="material-button material-button-light" href="{{ route(auth('owner')->check() ? 'owner.kalkulator.pdf' : 'employee.kalkulator.pdf', $savedOfferId) }}" target="_blank" rel="noopener">Cetak PDF</a>
                        @endif
                        @if (auth('employee')->check())
                            <button class="material-button material-button-light" type="button" wire:click="addToCart" wire:loading.attr="disabled" wire:target="addToCart">Masukkan ke keranjang kasir</button>
                        @endif
                    </div>
                    @error('offer') <div class="material-alert">{{ $message }}</div> @enderror
                </section>
            @endif
        </section>
    @else
        <section class="material-card">
            <h2>Penawaran tersimpan</h2>
            @error('offer') <div class="material-alert">{{ $message }}</div> @enderror
            <div class="material-table-wrap">
                <table class="material-table">
                    <thead><tr><th>Kode</th><th>Pelanggan</th><th>Tanggal</th><th>Jumlah item</th><th>Total</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                        @forelse ($offers as $offer)
                            <tr>
                                <td>{{ $offer->kode }}</td>
                                <td>{{ $offer->nama_pelanggan }}</td>
                                <td>{{ $offer->created_at?->format('d/m/Y') }}</td>
                                <td>{{ $offer->items_count }}</td>
                                <td>Rp{{ number_format((float) $offer->total, 0, ',', '.') }}</td>
                                <td>{{ ucfirst($offer->status) }}</td>
                                <td class="material-row-actions">
                                    <a class="material-link-button" href="{{ route(auth('owner')->check() ? 'owner.kalkulator.pdf' : 'employee.kalkulator.pdf', $offer) }}" target="_blank" rel="noopener">Cetak PDF</a>
                                    @if (auth('employee')->check())
                                        <button class="material-link-button" type="button" wire:click="addOfferToCart({{ $offer->id }})">Jadikan transaksi</button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td class="material-empty" colspan="7">Belum ada penawaran tersimpan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $offers->links() }}
        </section>
    @endif
</section>
