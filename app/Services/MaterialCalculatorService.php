<?php

namespace App\Services;

use App\Models\JenisPekerjaan;
use Illuminate\Validation\ValidationException;

class MaterialCalculatorService
{
    private const SCALE = 6;

    public function calculate(array $workItems): array
    {
        $works = [];
        $materials = [];

        foreach ($workItems as $index => $input) {
            $job = JenisPekerjaan::query()
                ->whereKey($input['jenis_pekerjaan_id'] ?? null)
                ->where('aktif', true)
                ->with(['koefisienMaterial.barang'])
                ->first();

            if (! $job) {
                throw ValidationException::withMessages([
                    "works.{$index}.jenis_pekerjaan_id" => 'Pilih jenis pekerjaan yang masih aktif.',
                ]);
            }

            $areaOrVolume = (string) $input['volume_input'];
            $effectiveVolume = $job->butuh_tebal
                ? bcdiv(bcmul($areaOrVolume, (string) $input['tebal_cm'], self::SCALE), '100', self::SCALE)
                : $areaOrVolume;
            $layers = (int) ($input['jumlah_lapis'] ?? 1);
            $workMaterials = [];

            foreach ($job->koefisienMaterial as $coefficient) {
                $raw = $coefficient->koefisien === null
                    ? null
                    : bcmul(
                        bcmul(
                            bcmul($effectiveVolume, (string) $coefficient->koefisien, self::SCALE),
                            bcdiv(bcadd('100', (string) $coefficient->persen_susut, self::SCALE), '100', self::SCALE),
                            self::SCALE
                        ),
                        $coefficient->per_lapis ? (string) $layers : '1',
                        self::SCALE
                    );

                $line = [
                    'nama_material' => $coefficient->nama_material,
                    'barang_id' => $coefficient->barang_id,
                    'barang' => $coefficient->barang,
                    'jumlah_hitung' => $raw,
                    'satuan_koefisien' => $coefficient->satuan_koefisien,
                    'volume_input' => $areaOrVolume,
                    'tebal_cm' => $input['tebal_cm'] ?? null,
                    'jumlah_lapis' => $job->butuh_lapis ? $layers : null,
                    'jenis_pekerjaan_id' => $job->id,
                    'jenis_pekerjaan' => $job->nama,
                ];
                $workMaterials[] = $line;

                $key = $coefficient->barang_id
                    ? 'barang:'.$coefficient->barang_id
                    : 'missing:'.mb_strtolower($coefficient->nama_material).'|'.$coefficient->satuan_koefisien;

                if (! isset($materials[$key])) {
                    $materials[$key] = [
                        'nama_material' => $coefficient->nama_material,
                        'barang_id' => $coefficient->barang_id,
                        'barang' => $coefficient->barang,
                        'jumlah_hitung' => $raw,
                        'satuan_koefisien' => $coefficient->satuan_koefisien,
                        'work_lines' => [$line],
                    ];
                } elseif ($raw !== null && $materials[$key]['jumlah_hitung'] !== null) {
                    $materials[$key]['jumlah_hitung'] = bcadd($materials[$key]['jumlah_hitung'], $raw, self::SCALE);
                    $materials[$key]['work_lines'][] = $line;
                }
            }

            $works[] = [
                'jenis_pekerjaan_id' => $job->id,
                'jenis_pekerjaan' => $job->nama,
                'volume_input' => $areaOrVolume,
                'volume_efektif' => $effectiveVolume,
                'satuan_volume' => $job->butuh_tebal ? 'm3' : $job->satuan_volume,
                'tebal_cm' => $input['tebal_cm'] ?? null,
                'jumlah_lapis' => $job->butuh_lapis ? $layers : null,
                'materials' => $workMaterials,
            ];
        }

        $total = '0.00';
        foreach ($materials as &$material) {
            $product = $material['barang'];
            $material['satuan_jual'] = $product?->satuan ?? $material['satuan_koefisien'];
            $material['harga_satuan'] = (string) ($product?->harga_jual ?? '0.00');
            $material['harga_tersedia'] = $product !== null
                && bccomp((string) ($product->harga_jual ?? '0'), '0', 2) > 0;
            $material['stok'] = (string) ($product?->stok ?? '0');
            $material['tersedia'] = $product !== null;

            if ($product && $material['jumlah_hitung'] !== null) {
                $required = $material['jumlah_hitung'];
                $step = (string) ($product->ukuran_minimal_jual ?? '0');
                if (bccomp($step, '0', self::SCALE) > 0) {
                    $required = bcmul($this->ceilRatio($required, $step), $step, self::SCALE);
                }
                $factor = (string) ($product->isi_per_satuan_jual ?: '1');
                $saleQuantity = $this->ceilRatio($required, $factor);
                $subtotal = $material['harga_tersedia']
                    ? bcmul($saleQuantity, $material['harga_satuan'], 2)
                    : '0.00';

                $material['jumlah_dibulatkan'] = $saleQuantity;
                $material['subtotal'] = $subtotal;
                $material['status_stok'] = bccomp($material['stok'], $saleQuantity, 3) >= 0 ? 'cukup' : 'kurang';
                $total = bcadd($total, $subtotal, 2);
            } else {
                $material['jumlah_dibulatkan'] = '0';
                $material['subtotal'] = '0.00';
                $material['status_stok'] = 'tidak tersedia';
            }
        }
        unset($material);

        return [
            'works' => $works,
            'materials' => array_values($materials),
            'total' => $total,
        ];
    }

    private function ceilRatio(string $value, string $unitSize): string
    {
        if (bccomp($unitSize, '0', self::SCALE) <= 0) {
            throw ValidationException::withMessages([
                'conversion' => 'Konversi satuan jual harus lebih besar dari nol.',
            ]);
        }

        $wholeUnits = bcdiv($value, $unitSize, 0);
        $covered = bcmul($wholeUnits, $unitSize, self::SCALE);

        return bccomp($covered, $value, self::SCALE) < 0
            ? bcadd($wholeUnits, '1', 0)
            : $wholeUnits;
    }
}
