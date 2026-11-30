<div class="material-customer-grid">
    <label>
        <span>Nama pelanggan</span>
        <input type="text" wire:model="namaPelanggan" maxlength="100">
        @error('namaPelanggan') <small class="material-error">{{ $message }}</small> @enderror
    </label>
    <label>
        <span>No. telepon</span>
        <input type="tel" wire:model="noTelepon" maxlength="20">
        @error('noTelepon') <small class="material-error">{{ $message }}</small> @enderror
    </label>
    <label class="material-field-wide">
        <span>Alamat pengiriman</span>
        <input type="text" wire:model="alamatPengiriman" maxlength="255">
        @error('alamatPengiriman') <small class="material-error">{{ $message }}</small> @enderror
    </label>
    @if (isset($catatan))
        <label class="material-field-wide">
            <span>Catatan</span>
            <textarea wire:model="catatan" rows="2" maxlength="2000"></textarea>
            @error('catatan') <small class="material-error">{{ $message }}</small> @enderror
        </label>
    @endif
</div>
