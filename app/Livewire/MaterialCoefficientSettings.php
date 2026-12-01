<?php

namespace App\Livewire;

use App\Models\JenisPekerjaan;
use App\Models\KoefisienMaterial;
use App\Models\Persediaan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;

class MaterialCoefficientSettings extends Component
{
    public array $rows = [];
    public array $newJob = [
        'nama' => '',
        'satuan_volume' => 'm2',
        'butuh_tebal' => false,
        'butuh_lapis' => false,
        'deskripsi' => '',
    ];
    public array $newMaterials = [];
    public string $savedMessage = '';

    public function mount(): void
    {
        $this->addNewMaterial();
        $this->loadRows();
    }

    public function addNewMaterial(): void
    {
        $this->newMaterials[] = [
            'nama_material' => '',
            'barang_id' => '',
            'koefisien' => '',
            'satuan_koefisien' => 'kg',
            'persen_susut' => '5',
            'per_lapis' => false,
        ];
    }

    public function removeNewMaterial(int $index): void
    {
        if (count($this->newMaterials) > 1 && isset($this->newMaterials[$index])) {
            unset($this->newMaterials[$index]);
            $this->newMaterials = array_values($this->newMaterials);
        }
    }

    public function createJob(): void
    {
        $this->validate([
            'newJob.nama' => ['required', 'string', 'max:255', Rule::unique('jenis_pekerjaan', 'nama')],
            'newJob.satuan_volume' => ['required', Rule::in(['m2', 'm3'])],
            'newJob.butuh_tebal' => ['boolean'],
            'newJob.butuh_lapis' => ['boolean'],
            'newJob.deskripsi' => ['nullable', 'string', 'max:2000'],
            'newMaterials' => ['required', 'array', 'min:1', 'max:20'],
            'newMaterials.*.nama_material' => ['required', 'string', 'max:100'],
            'newMaterials.*.barang_id' => ['nullable', Rule::exists('persediaan', 'id_persediaan')],
            'newMaterials.*.koefisien' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'newMaterials.*.satuan_koefisien' => [
                'required',
                Rule::in(['kg', 'm3', 'liter', 'biji', 'm2', 'lembar', 'batang']),
            ],
            'newMaterials.*.persen_susut' => ['required', 'numeric', 'min:0', 'max:100'],
            'newMaterials.*.per_lapis' => ['boolean'],
        ], [
            'newJob.nama.required' => 'Nama jenis pekerjaan wajib diisi.',
            'newJob.nama.unique' => 'Jenis pekerjaan dengan nama tersebut sudah ada.',
            'newMaterials.required' => 'Tambahkan minimal satu material.',
            'newMaterials.*.nama_material.required' => 'Nama material wajib diisi.',
            'newMaterials.*.koefisien.numeric' => 'Koefisien harus berupa angka.',
            'newMaterials.*.satuan_koefisien.required' => 'Pilih satuan teknis material.',
            'newMaterials.*.persen_susut.required' => 'Persen susut wajib diisi.',
        ]);

        DB::transaction(function (): void {
            $job = JenisPekerjaan::query()->create([
                'nama' => $this->newJob['nama'],
                'satuan_volume' => $this->newJob['satuan_volume'],
                'butuh_tebal' => (bool) $this->newJob['butuh_tebal'],
                'butuh_lapis' => (bool) $this->newJob['butuh_lapis'],
                'deskripsi' => $this->newJob['deskripsi'] ?: null,
                'aktif' => true,
            ]);

            foreach ($this->newMaterials as $material) {
                KoefisienMaterial::query()->create([
                    'jenis_pekerjaan_id' => $job->id,
                    'nama_material' => $material['nama_material'],
                    'barang_id' => $material['barang_id'] ?: null,
                    'koefisien' => $material['koefisien'] === '' ? null : $material['koefisien'],
                    'satuan_koefisien' => $material['satuan_koefisien'],
                    'persen_susut' => $material['persen_susut'],
                    'per_lapis' => (bool) $material['per_lapis'],
                    'sumber' => 'Input manual; verifikasi teknisi',
                ]);
            }
        });

        $this->newJob = [
            'nama' => '',
            'satuan_volume' => 'm2',
            'butuh_tebal' => false,
            'butuh_lapis' => false,
            'deskripsi' => '',
        ];
        $this->newMaterials = [];
        $this->addNewMaterial();
        $this->savedMessage = 'Jenis pekerjaan dan koefisien material berhasil ditambahkan.';
        $this->loadRows();
    }

    public function save(): void
    {
        $this->validate([
            'rows' => ['required', 'array'],
            'rows.*.id' => ['required', 'integer', 'exists:koefisien_material,id'],
            'rows.*.nama_material' => ['required', 'string', 'max:100'],
            'rows.*.barang_id' => ['nullable', Rule::exists('persediaan', 'id_persediaan')],
            'rows.*.koefisien' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'rows.*.persen_susut' => ['required', 'numeric', 'min:0', 'max:100'],
            'rows.*.per_lapis' => ['boolean'],
            'rows.*.isi_per_satuan_jual' => ['nullable', 'numeric', 'gt:0', 'max:999999999'],
            'rows.*.ukuran_minimal_jual' => ['nullable', 'numeric', 'gt:0', 'max:999999999'],
        ], [
            'rows.*.nama_material.required' => 'Nama material wajib diisi.',
            'rows.*.koefisien.numeric' => 'Koefisien harus berupa angka.',
            'rows.*.persen_susut.required' => 'Persen susut wajib diisi.',
            'rows.*.persen_susut.max' => 'Persen susut maksimal 100%.',
            'rows.*.isi_per_satuan_jual.gt' => 'Isi per satuan jual harus lebih besar dari nol.',
        ]);

        foreach ($this->rows as $row) {
            $coefficient = KoefisienMaterial::query()->findOrFail($row['id']);
            $coefficient->update([
                'nama_material' => $row['nama_material'],
                'barang_id' => $row['barang_id'] ?: null,
                'koefisien' => $row['koefisien'] === '' ? null : $row['koefisien'],
                'persen_susut' => $row['persen_susut'],
                'per_lapis' => (bool) ($row['per_lapis'] ?? false),
            ]);

            if ($row['barang_id']) {
                Persediaan::query()->whereKey($row['barang_id'])->update([
                    'isi_per_satuan_jual' => $row['isi_per_satuan_jual'] ?: 1,
                    'ukuran_minimal_jual' => $row['ukuran_minimal_jual'] ?: null,
                ]);
            }
        }

        $this->savedMessage = 'Perubahan koefisien dan konversi berhasil disimpan.';
        $this->loadRows();
    }

    private function loadRows(): void
    {
        $this->rows = KoefisienMaterial::query()
            ->with(['jenisPekerjaan', 'barang'])
            ->orderBy('jenis_pekerjaan_id')
            ->orderBy('id')
            ->get()
            ->map(fn (KoefisienMaterial $item) => [
                'id' => $item->id,
                'job' => $item->jenisPekerjaan->nama,
                'nama_material' => $item->nama_material,
                'barang_id' => $item->barang_id ?? '',
                'koefisien' => $item->koefisien ?? '',
                'satuan_koefisien' => $item->satuan_koefisien,
                'persen_susut' => $item->persen_susut,
                'per_lapis' => $item->per_lapis,
                'isi_per_satuan_jual' => $item->barang?->isi_per_satuan_jual ?? '1',
                'ukuran_minimal_jual' => $item->barang?->ukuran_minimal_jual ?? '',
                'satuan_jual' => $item->barang?->satuan ?? '',
                'sumber' => $item->sumber,
            ])->all();
    }

    public function render()
    {
        return view('livewire.material-coefficient-settings', [
            'products' => Persediaan::query()->orderBy('nama_barang')->get(),
            'jobs' => JenisPekerjaan::query()->orderBy('nama')->get(),
        ])->layout('layouts.app', ['title' => 'Pengaturan Koefisien Material | GudangIn']);
    }
}
