<?php

namespace App\Services;

use App\Models\Penawaran;
use App\Models\PenawaranItem;
use App\Models\JenisPekerjaan;
use Illuminate\Support\Str;

class MaterialOfferService
{
    public function create(array $calculation, array $works, array $customer): Penawaran
    {
        $offer = Penawaran::query()->create([
            'kode' => 'OFF-'.now()->format('ymdHis').'-'.Str::upper(Str::random(3)),
            'nama_pelanggan' => $customer['nama_pelanggan'],
            'no_telepon' => $customer['no_telepon'] ?: null,
            'alamat_pengiriman' => $customer['alamat_pengiriman'] ?: null,
            'status' => 'draft',
            'total' => $calculation['total'],
            'catatan' => $customer['catatan'] ?: null,
            'pekerjaan' => collect($works)->map(function (array $work): array {
                $work['nama'] = JenisPekerjaan::query()->whereKey($work['jenis_pekerjaan_id'])->value('nama');

                return $work;
            })->all(),
            'user_id' => auth('employee')->id() ?? auth('owner')->id(),
        ]);

        foreach ($calculation['materials'] as $material) {
            $workLines = $material['work_lines'];
            $jobIds = collect($workLines)->pluck('jenis_pekerjaan_id')->unique();
            $inputVolume = '0';
            foreach ($workLines as $line) {
                $inputVolume = bcadd($inputVolume, (string) $line['volume_input'], 6);
            }

            PenawaranItem::query()->create([
                'penawaran_id' => $offer->id,
                'jenis_pekerjaan_id' => $jobIds->count() === 1 ? $jobIds->first() : null,
                'barang_id' => $material['barang_id'],
                'nama_material' => $material['nama_material'],
                'volume_input' => $inputVolume,
                'tebal_cm' => $jobIds->count() === 1 ? ($workLines[0]['tebal_cm'] ?? null) : null,
                'jumlah_lapis' => $jobIds->count() === 1 ? ($workLines[0]['jumlah_lapis'] ?? null) : null,
                'jumlah_hitung' => $material['jumlah_hitung'],
                'satuan_hitung' => $material['satuan_koefisien'],
                'jumlah_dibulatkan' => $material['jumlah_dibulatkan'],
                'satuan_jual' => $material['satuan_jual'],
                'harga_satuan' => $material['harga_tersedia'] ? $material['harga_satuan'] : 0,
                'subtotal' => $material['subtotal'],
            ]);
        }

        return $offer;
    }
}
