<div class="material-modal-host"
    x-data="{ open: false }"
    x-on:open-material-calculator.window="open = true"
    x-on:material-cart-add.window="open = false"
    x-show="open"
    x-cloak
    x-on:keydown.escape.window="open = false">
    <div class="material-modal-backdrop" x-on:click="open = false">
        <section class="material-modal" role="dialog" aria-modal="true" aria-labelledby="material-modal-title" x-on:click.stop>
            <header class="material-modal-header">
                <div>
                    <p class="material-eyebrow">Perencanaan proyek</p>
                    <h2 id="material-modal-title">Kalkulator Kebutuhan Material</h2>
                </div>
                <button type="button" class="material-close-button" aria-label="Tutup" x-on:click="open = false">×</button>
            </header>

            <div class="material-modal-content">
                @if (! $calculatorReady)
                    <div class="material-alert">Kalkulator belum siap. Jalankan migration fitur kalkulator material terlebih dahulu.</div>
                @else
                    <div class="material-customer-grid material-customer-compact">
                        <label class="material-field-wide">
                            <span>Nama pelanggan</span>
                            <input type="text" wire:model="namaPelanggan" maxlength="100">
                            @error('namaPelanggan') <small class="material-error">{{ $message }}</small> @enderror
                        </label>
                        <label>
                            <span>No. telepon</span>
                            <input type="tel" wire:model="noTelepon" maxlength="20">
                        </label>
                        <label>
                            <span>Alamat pengiriman</span>
                            <input type="text" wire:model="alamatPengiriman" maxlength="255">
                        </label>
                    </div>

                    @include('livewire.partials.material-work-form')
                    <div class="material-actions">
                        <button class="material-button material-button-primary" type="button" wire:click="calculate" wire:loading.attr="disabled" wire:target="calculate">
                            <span wire:loading.remove wire:target="calculate">Hitung</span>
                            <span wire:loading wire:target="calculate">Menghitung...</span>
                        </button>
                    </div>
                    @error('calculation') <div class="material-alert">{{ $message }}</div> @enderror
                    @include('livewire.partials.material-results')

                    @if ($calculation !== [])
                        <div class="material-actions material-actions-wrap">
                            <button class="material-button material-button-primary" type="button" wire:click="addToCart" wire:loading.attr="disabled" wire:target="addToCart">Masukkan ke keranjang</button>
                            <button class="material-button material-button-light" type="button" wire:click="saveOffer" wire:loading.attr="disabled" wire:target="saveOffer">Simpan penawaran</button>
                            @if ($savedOfferId)
                                <a class="material-button material-button-light" href="{{ route('employee.kalkulator.pdf', $savedOfferId) }}" target="_blank" rel="noopener">Cetak PDF</a>
                            @endif
                        </div>
                    @endif
                @endif
            </div>
        </section>
    </div>
</div>
