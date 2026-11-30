<?php

namespace App\Livewire;

use App\Models\JenisPekerjaan;
use App\Models\Penawaran;
use App\Models\PenawaranItem;
use App\Services\MaterialCalculatorService;
use App\Services\MaterialOfferService;
use Illuminate\Validation\Rule;
use Livewire\Component;

class MaterialCalculatorPage extends Component
{
    public string $tab = 'hitung';
    public array $works = [];
    public array $calculation = [];
    public string $namaPelanggan = '';
    public string $noTelepon = '';
    public string $alamatPengiriman = '';
    public string $catatan = '';
    public ?int $savedOfferId = null;

    public function mount(): void
    {
        $this->works = [$this->blankWork()];
    }

    public function addWork(): void
    {
        $this->works[] = $this->blankWork();
        $this->invalidateCalculation();
    }

    public function removeWork(int $index): void
    {
        if (count($this->works) > 1) {
            unset($this->works[$index]);
            $this->works = array_values($this->works);
            $this->invalidateCalculation();
        }
    }

    public function updated(string $property): void
    {
        if (str_starts_with($property, 'works.')) {
            $this->invalidateCalculation();
        }
    }

    public function calculate(MaterialCalculatorService $calculator): void
    {
        $this->validate($this->rules(), $this->messages());
        $this->calculation = $calculator->calculate($this->works);
    }

    public function saveOffer(MaterialCalculatorService $calculator, MaterialOfferService $offers): void
    {
        $this->validate(array_merge($this->rules(), [
            'namaPelanggan' => ['required', 'string', 'max:100'],
            'noTelepon' => ['nullable', 'string', 'max:20'],
            'alamatPengiriman' => ['nullable', 'string', 'max:255'],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ]), $this->messages());

        $calculation = $calculator->calculate($this->works);
        $offer = $offers->create($calculation, $this->works, [
            'nama_pelanggan' => $this->namaPelanggan,
            'no_telepon' => $this->noTelepon,
            'alamat_pengiriman' => $this->alamatPengiriman,
            'catatan' => $this->catatan,
        ]);

        $this->calculation = $calculation;
        $this->savedOfferId = $offer->id;
        $this->dispatch('offer-saved', message: "Penawaran {$offer->kode} tersimpan sebagai draft.");
        $this->tab = 'penawaran';
    }

    public function addOfferToCart(int $offerId): void
    {
        abort_unless(auth('employee')->check(), 403);
        $offer = Penawaran::query()->with('items.barang')->findOrFail($offerId);
        $items = $offer->items
            ->filter(fn (PenawaranItem $item) => $item->barang
                && bccomp((string) $item->harga_satuan, '0', 2) > 0
                && bccomp((string) $item->jumlah_dibulatkan, '0', 3) > 0)
            ->groupBy('barang_id')
            ->map(function ($lines) {
                $item = $lines->first();

                return [
                    'id' => $item->barang_id,
                    'name' => $item->barang->nama_barang,
                    'unit' => $item->satuan_jual,
                    'price' => $item->harga_satuan,
                    'quantity' => $lines->reduce(
                        fn (string $total, PenawaranItem $line) => bcadd($total, (string) $line->jumlah_dibulatkan, 3),
                        '0'
                    ),
                    'stock' => $item->barang->stok,
                ];
            })->values()->all();

        if ($items === []) {
            $this->addError('offer', 'Penawaran ini belum memiliki barang tersedia dengan harga yang dapat dimasukkan ke keranjang.');

            return;
        }

        $offer->update(['status' => 'jadi transaksi']);
        session()->flash('material_cart', [
            'items' => $items,
            'customer' => [
                'name' => $offer->nama_pelanggan,
                'phone' => $offer->no_telepon,
                'address' => $offer->alamat_pengiriman,
            ],
        ]);
        $this->redirectRoute('employee.penjualan.index');
    }

    public function addToCart(): void
    {
        $this->validate([
            'namaPelanggan' => ['required', 'string', 'max:100'],
            'alamatPengiriman' => ['required', 'string', 'max:255'],
        ], [
            'namaPelanggan.required' => 'Nama pelanggan wajib diisi sebelum membuka kasir.',
            'alamatPengiriman.required' => 'Alamat pengiriman wajib diisi sebelum membuka kasir.',
        ]);

        if ($this->calculation === []) {
            $this->addError('calculation', 'Hitung kebutuhan material terlebih dahulu.');

            return;
        }

        $items = collect($this->calculation['materials'])
            ->filter(fn (array $material) => $material['tersedia']
                && $material['harga_tersedia']
                && bccomp((string) $material['jumlah_dibulatkan'], '0', 3) > 0)
            ->map(fn (array $material) => [
                'id' => $material['barang_id'],
                'name' => $material['barang']->nama_barang,
                'unit' => $material['barang']->satuan,
                'price' => $material['harga_satuan'],
                'quantity' => $material['jumlah_dibulatkan'],
                'stock' => $material['stok'],
            ])->values()->all();

        if ($items === []) {
            $this->addError('calculation', 'Tidak ada material tersedia dengan harga yang dapat dimasukkan ke keranjang.');

            return;
        }

        session()->flash('material_cart', [
            'items' => $items,
            'customer' => [
                'name' => $this->namaPelanggan,
                'phone' => $this->noTelepon,
                'address' => $this->alamatPengiriman,
            ],
        ]);
        $this->redirectRoute('employee.penjualan.index');
    }

    private function blankWork(): array
    {
        return [
            'jenis_pekerjaan_id' => '',
            'volume_input' => '',
            'tebal_cm' => '',
            'jumlah_lapis' => 2,
        ];
    }

    private function invalidateCalculation(): void
    {
        $this->calculation = [];
        $this->savedOfferId = null;
    }

    private function rules(): array
    {
        $rules = [
            'works' => ['required', 'array', 'min:1', 'max:10'],
            'works.*.jenis_pekerjaan_id' => [
                'required',
                Rule::exists('jenis_pekerjaan', 'id')->where('aktif', true),
            ],
            'works.*.volume_input' => ['required', 'numeric', 'gt:0', 'max:10000'],
        ];

        foreach ($this->works as $index => $work) {
            $job = JenisPekerjaan::query()->find($work['jenis_pekerjaan_id'] ?? null);
            $rules["works.{$index}.tebal_cm"] = $job?->butuh_tebal
                ? ['required', 'numeric', 'gt:0', 'max:100']
                : ['nullable', 'numeric', 'gt:0', 'max:100'];
            $rules["works.{$index}.jumlah_lapis"] = $job?->butuh_lapis
                ? ['required', 'integer', 'min:1', 'max:10']
                : ['nullable', 'integer', 'min:1', 'max:10'];
        }

        return $rules;
    }

    private function messages(): array
    {
        return [
            'works.*.jenis_pekerjaan_id.required' => 'Pilih jenis pekerjaan.',
            'works.*.jenis_pekerjaan_id.exists' => 'Jenis pekerjaan tidak aktif atau tidak tersedia.',
            'works.*.volume_input.required' => 'Masukkan volume lebih dari nol.',
            'works.*.volume_input.gt' => 'Volume harus lebih besar dari nol.',
            'works.*.volume_input.max' => 'Volume maksimal 10.000.',
            'works.*.tebal_cm.gt' => 'Tebal harus lebih besar dari nol.',
            'works.*.tebal_cm.max' => 'Tebal maksimal 100 cm.',
            'works.*.jumlah_lapis.min' => 'Jumlah lapis minimal 1.',
            'works.*.jumlah_lapis.max' => 'Jumlah lapis maksimal 10.',
            'namaPelanggan.required' => 'Nama pelanggan wajib diisi untuk penawaran.',
            'namaPelanggan.max' => 'Nama pelanggan maksimal 100 karakter.',
            'noTelepon.max' => 'No. telepon maksimal 20 karakter.',
            'alamatPengiriman.max' => 'Alamat pengiriman maksimal 255 karakter.',
            'catatan.max' => 'Catatan maksimal 2.000 karakter.',
        ];
    }

    public function render()
    {
        return view('livewire.material-calculator-page', [
            'jobs' => JenisPekerjaan::query()->where('aktif', true)->orderBy('nama')->get(),
            'offers' => Penawaran::query()->withCount('items')->latest()->paginate(10),
        ])->extends('layouts.app')->section('content');
    }
}
