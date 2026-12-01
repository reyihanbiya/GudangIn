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
        $this->setConversion('Mortar plester 40 kg', '40', null);
        $this->setConversion('Pasir pasang', '1', null);
        $this->setConversion('Batu split', '1', null);
        $this->setConversion('Bata merah', '1', null);
        $this->setConversion('Keramik 40 x 40 cm', '0.96', '0.16');
        $this->setConversion('Keramik 60 x 60 cm', '1.44', '0.36');
        $this->setConversion('Cat tembok interior 5 kg', '5', null);
        $this->setConversion('Bata ringan AAC 10 x 20 x 60 cm', '1', null);
        $this->setConversion('Mortar perekat bata ringan 40 kg', '40', null);
        $this->setConversion('Mortar acian 20 kg', '20', null);
        $this->setConversion('Mortar perekat keramik 25 kg', '25', null);
        $this->setConversion('Nat keramik 1 kg', '1', null);
        $this->setConversion('Plamir tembok 5 kg', '5', null);
        $this->setConversion('Cat dasar interior 5 liter', '5', null);
        $this->setConversion('Cat dasar eksterior 5 liter', '5', null);
        $this->setConversion('Cat eksterior 5 liter', '5', null);
        $this->setConversion('Cat dasar kayu dan besi 1 kg', '1', null);
        $this->setConversion('Gypsum board 9 mm 120 x 240 cm', '2.88', null);
        $this->setConversion('Sekrup gypsum 100 pcs', '100', null);
        $this->setConversion('Waterproofing coating 20 kg', '20', null);
        $this->setConversion('Amplas tembok 1 lembar', '1', null);
        $this->setConversion('Hollow galvanis 4 x 4 cm 4 m', '4', null);
        $this->setConversion('Cat kayu dan besi 1 kg', '1', null);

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
                    ['Plamir', 'Plamir tembok 5 kg', '0.1', 'kg', '5'],
                    ['Cat dasar', 'Cat dasar interior 5 liter', '0.1', 'liter', '5'],
                    ['Cat finishing', 'Cat tembok interior 5 kg', '0.1', 'liter', '5', true],
                    ['Amplas', 'Amplas tembok 1 lembar', '0.1', 'lembar', '5'],
                ],
            ],
            [
                'nama' => 'Pasang keramik lantai',
                'satuan_volume' => 'm2',
                'deskripsi' => 'Keramik diberi susut 10%; material lainnya 5%.',
                'materials' => [
                    ['Keramik 40 x 40 cm', 'Keramik 40 x 40 cm', '1', 'm2', '10'],
                    ['Semen perekat', 'Mortar perekat keramik 25 kg', '5', 'kg', '5'],
                    ['Nat keramik', 'Nat keramik 1 kg', '0.3', 'kg', '5'],
                ],
            ],
            [
                'nama' => 'Pasang dinding bata ringan nonstruktural',
                'satuan_volume' => 'm2',
                'deskripsi' => 'Perkiraan material partisi bata ringan; ukuran bata dan kebutuhan perekat wajib disesuaikan dengan produk aktual.',
                'materials' => [
                    ['Bata ringan AAC', 'Bata ringan AAC 10 x 20 x 60 cm', '8.5', 'biji', '5'],
                    ['Mortar perekat bata ringan', 'Mortar perekat bata ringan 40 kg', '4.5', 'kg', '5'],
                ],
            ],
            [
                'nama' => 'Acian dinding',
                'satuan_volume' => 'm2',
                'deskripsi' => 'Perkiraan lapisan acian tipis; ikuti ketebalan dan daya sebar pada kemasan produk.',
                'materials' => [
                    ['Mortar acian', 'Mortar acian 20 kg', '1.5', 'kg', '5'],
                ],
            ],
            [
                'nama' => 'Pengecatan dinding eksterior',
                'satuan_volume' => 'm2',
                'butuh_lapis' => true,
                'deskripsi' => 'Perkiraan cat dasar dan cat eksterior per lapis; daya sebar bergantung kondisi permukaan.',
                'materials' => [
                    ['Cat dasar eksterior', 'Cat dasar eksterior 5 liter', '0.1', 'liter', '5'],
                    ['Cat eksterior', 'Cat eksterior 5 liter', '0.1', 'liter', '5', true],
                ],
            ],
            [
                'nama' => 'Pengecatan kayu dan besi',
                'satuan_volume' => 'm2',
                'butuh_lapis' => true,
                'deskripsi' => 'Perkiraan primer dan cat akhir per lapis; ikuti daya sebar produk dan kondisi permukaan.',
                'materials' => [
                    ['Cat dasar kayu dan besi', 'Cat dasar kayu dan besi 1 kg', '0.1', 'kg', '5'],
                    ['Cat akhir kayu dan besi', 'Cat kayu dan besi 1 kg', '0.1', 'kg', '5', true],
                ],
            ],
            [
                'nama' => 'Pemasangan plafon gypsum nonstruktural',
                'satuan_volume' => 'm2',
                'deskripsi' => 'Perkiraan papan, sekrup, dan hollow plafon; tidak mencakup desain atau verifikasi rangka.',
                'materials' => [
                    ['Gypsum board', 'Gypsum board 9 mm 120 x 240 cm', '0.36', 'm2', '5'],
                    ['Sekrup gypsum', 'Sekrup gypsum 100 pcs', '20', 'biji', '5'],
                    ['Hollow galvanis', 'Hollow galvanis 4 x 4 cm 4 m', '1.5', 'm', '10'],
                ],
            ],
            [
                'nama' => 'Pasang keramik dinding',
                'satuan_volume' => 'm2',
                'deskripsi' => 'Perkiraan kebutuhan keramik dan perekat; sesuaikan pola potongan dan ukuran aktual.',
                'materials' => [
                    ['Keramik 40 x 40 cm', 'Keramik 40 x 40 cm', '1', 'm2', '10'],
                    ['Mortar perekat keramik', 'Mortar perekat keramik 25 kg', '5', 'kg', '5'],
                    ['Nat keramik', 'Nat keramik 1 kg', '0.3', 'kg', '5'],
                ],
            ],
            [
                'nama' => 'Waterproofing area basah',
                'satuan_volume' => 'm2',
                'butuh_lapis' => true,
                'deskripsi' => 'Perkiraan pelapis waterproofing; jumlah lapis dan daya sebar mengikuti spesifikasi produk.',
                'materials' => [
                    ['Waterproofing coating', 'Waterproofing coating 20 kg', '1.2', 'kg', '5', true],
                ],
            ],
            [
                'nama' => 'Plester dinding bata ringan',
                'satuan_volume' => 'm2',
                'deskripsi' => 'Perkiraan plester menggunakan mortar khusus; sesuaikan ketebalan dan daya sebar produk.',
                'materials' => [
                    ['Mortar plester', 'Mortar plester 40 kg', '12', 'kg', '5'],
                ],
            ],
            [
                'nama' => 'Pasang keramik lantai 60 x 60 cm',
                'satuan_volume' => 'm2',
                'deskripsi' => 'Perkiraan keramik, perekat, dan nat; pola serta ukuran aktual memengaruhi kebutuhan.',
                'materials' => [
                    ['Keramik 60 x 60 cm', 'Keramik 60 x 60 cm', '1', 'm2', '10'],
                    ['Mortar perekat keramik', 'Mortar perekat keramik 25 kg', '5', 'kg', '5'],
                    ['Nat keramik', 'Nat keramik 1 kg', '0.3', 'kg', '5'],
                ],
            ],
            [
                'nama' => 'Pemasangan panel gypsum satu sisi nonstruktural',
                'satuan_volume' => 'm2',
                'deskripsi' => 'Perkiraan panel satu sisi beserta rangka dan sekrup; bukan desain atau verifikasi struktur.',
                'materials' => [
                    ['Gypsum board', 'Gypsum board 9 mm 120 x 240 cm', '0.36', 'm2', '5'],
                    ['Sekrup gypsum', 'Sekrup gypsum 100 pcs', '20', 'biji', '5'],
                    ['Hollow galvanis', 'Hollow galvanis 4 x 4 cm 4 m', '1.5', 'm', '10'],
                ],
            ],
            [
                'nama' => 'Pengecatan plafon interior',
                'satuan_volume' => 'm2',
                'butuh_lapis' => true,
                'deskripsi' => 'Perkiraan plamir, cat dasar, dan cat akhir; daya sebar mengikuti kondisi plafon dan label produk.',
                'materials' => [
                    ['Plamir', 'Plamir tembok 5 kg', '0.1', 'kg', '5'],
                    ['Cat dasar', 'Cat dasar interior 5 liter', '0.1', 'liter', '5'],
                    ['Cat finishing', 'Cat tembok interior 5 kg', '0.1', 'liter', '5', true],
                    ['Amplas', 'Amplas tembok 1 lembar', '0.1', 'lembar', '5'],
                ],
            ],
            [
                'nama' => 'Waterproofing teras dan balkon',
                'satuan_volume' => 'm2',
                'butuh_lapis' => true,
                'deskripsi' => 'Perkiraan pelapis untuk permukaan teras/balkon; ikuti jumlah lapis dan daya sebar pada kemasan.',
                'materials' => [
                    ['Waterproofing coating', 'Waterproofing coating 20 kg', '1.2', 'kg', '5', true],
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
                        'sumber' => 'Asumsi awal; verifikasi teknisi dan kemasan produk',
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
