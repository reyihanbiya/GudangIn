<?php

namespace Database\Seeders;

use App\Models\JenisPekerjaan;
use App\Models\KoefisienMaterial;
use App\Models\Persediaan;
use Illuminate\Database\Seeder;

class MaterialCalculatorSeeder extends Seeder
{
    public function run(): void
    {
        $this->setConversion('Semen Gresik 50 kg', '50', null);
        $this->setConversion('Mortar instan 40 kg', '40', null);
        $this->setConversion('Pasir pasang', '1', null);
        $this->setConversion('Batu split', '1', null);
        $this->setConversion('Bata merah', '1', null);
        $this->setConversion('Keramik 40 x 40 cm', '0.96', '0.16');
        $this->setConversion('Cat tembok interior 5 kg', '5', null);

        $jobs = [
            [
                'nama' => 'Pasang dinding bata merah 1/2 bata',
                'satuan_volume' => 'm2',
                'deskripsi' => 'Pemasangan dinding bata merah setengah bata.',
                'materials' => [
                    ['Bata merah', 'Bata merah', '70', 'biji', '5'],
                    ['Semen', 'Semen Gresik 50 kg', '11.5', 'kg', '5'],
                    ['Pasir', 'Pasir pasang', '0.043', 'm3', '5'],
                ],
            ],
            [
                'nama' => 'Plester dinding tebal 15 mm',
                'satuan_volume' => 'm2',
                'deskripsi' => 'Plester dinding dengan ketebalan acuan 15 mm.',
                'materials' => [
                    ['Semen', 'Semen Gresik 50 kg', '6.3', 'kg', '5'],
                    ['Pasir', 'Pasir pasang', '0.024', 'm3', '5'],
                ],
            ],
            [
                'nama' => 'Cor lantai/rabat beton',
                'satuan_volume' => 'm3',
                'butuh_tebal' => true,
                'deskripsi' => 'Input luas lantai dan tebal cor dalam sentimeter.',
                'materials' => [
                    ['Semen', 'Semen Gresik 50 kg', '300', 'kg', '5'],
                    ['Pasir', 'Pasir pasang', '0.5', 'm3', '5'],
                    ['Kerikil', 'Batu split', '0.8', 'm3', '5'],
                ],
            ],
            [
                'nama' => 'Pengecatan dinding',
                'satuan_volume' => 'm2',
                'butuh_lapis' => true,
                'deskripsi' => 'Jumlah lapis finishing default 2. Koefisien cat finishing per lapis.',
                'materials' => [
                    ['Plamir', null, '0.1', 'kg', '5'],
                    ['Cat dasar', null, '0.1', 'liter', '5'],
                    ['Cat finishing', 'Cat tembok interior 5 kg', '0.1', 'liter', '5', true],
                    ['Amplas', null, null, 'lembar', '5'],
                ],
            ],
            [
                'nama' => 'Pasang keramik lantai',
                'satuan_volume' => 'm2',
                'deskripsi' => 'Keramik diberi susut 10%; material lainnya 5%.',
                'materials' => [
                    ['Keramik 40 x 40 cm', 'Keramik 40 x 40 cm', '1', 'm2', '10'],
                    ['Semen perekat', null, '5', 'kg', '5'],
                    ['Nat keramik', null, '0.3', 'kg', '5'],
                ],
            ],
        ];

        foreach ($jobs as $jobData) {
            $materials = $jobData['materials'];
            unset($jobData['materials']);
            $job = JenisPekerjaan::query()->updateOrCreate(
                ['nama' => $jobData['nama']],
                $jobData + ['aktif' => true]
            );

            foreach ($materials as $materialData) {
                [$name, $productName, $amount, $unit, $waste] = $materialData;
                $perLayer = $materialData[5] ?? false;
                $product = $productName
                    ? Persediaan::query()->where('nama_barang', $productName)->first()
                    : null;

                KoefisienMaterial::query()->updateOrCreate(
                    ['jenis_pekerjaan_id' => $job->id, 'nama_material' => $name],
                    [
                        'barang_id' => $product?->id_persediaan,
                        'koefisien' => $amount,
                        'satuan_koefisien' => $unit,
                        'persen_susut' => $waste,
                        'per_lapis' => $perLayer,
                        'sumber' => 'SNI/AHSP, perlu diverifikasi',
                    ]
                );
            }
        }
    }

    private function setConversion(string $productName, string $amount, ?string $minimum): void
    {
        Persediaan::query()->where('nama_barang', $productName)->update([
            'isi_per_satuan_jual' => $amount,
            'ukuran_minimal_jual' => $minimum,
        ]);
    }
}
