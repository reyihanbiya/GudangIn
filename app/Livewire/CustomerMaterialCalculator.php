<?php

namespace App\Livewire;

use App\Models\JenisPekerjaan;
use App\Models\Persediaan;
use App\Services\MaterialCalculatorService;
use Illuminate\Validation\Rule;
use Livewire\Component;

class CustomerMaterialCalculator extends Component
{
    public array $works = [];

    public array $calculation = [];

    public function mount(): void
    {
        $this->works = [$this->blankWork()];
    }

    public function addWork(): void
    {
        if (count($this->works) >= 10) {
            $this->addError('works', 'Maksimal 10 jenis pekerjaan dalam satu perhitungan.');

            return;
        }

        $this->works[] = $this->blankWork();
        $this->invalidateCalculation();
    }

    public function removeWork(int $index): void
    {
        if (count($this->works) <= 1 || ! array_key_exists($index, $this->works)) {
            return;
        }

        unset($this->works[$index]);
        $this->works = array_values($this->works);
        $this->invalidateCalculation();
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

    public function addToCart(MaterialCalculatorService $calculator): void
    {
        $this->validate($this->rules(), $this->messages());
        $this->calculation = $calculator->calculate($this->works);

        $cart = session()->get('customer_cart', []);
        if (! is_array($cart)) {
            $this->addError('cart', 'Isi keranjang tidak valid. Muat ulang halaman keranjang sebelum mencoba lagi.');

            return;
        }

        $materialRows = collect($this->calculation['materials']);
        $productIds = $materialRows
            ->pluck('barang_id')
            ->filter()
            ->unique()
            ->values();
        $products = Persediaan::query()
            ->whereIn('id_persediaan', $productIds)
            ->get()
            ->keyBy('id_persediaan');

        $nextCart = $cart;
        $added = [];
        $skipped = [];

        foreach ($materialRows as $material) {
            $productId = $material['barang_id'];
            $product = $productId ? $products->get($productId) : null;

            if (! $product || ! $material['tersedia'] || ! $material['harga_tersedia']) {
                $skipped[] = $material['barang']?->nama_barang ?? $material['nama_material'];

                continue;
            }

            $quantity = (string) $material['jumlah_dibulatkan'];
            if (bccomp($quantity, '0', 3) <= 0) {
                continue;
            }

            if (bccomp((string) $product->harga_jual, '0', 2) <= 0) {
                $skipped[] = $product->nama_barang;

                continue;
            }

            $existingQuantity = $nextCart[$productId] ?? 0;
            if (! is_numeric($existingQuantity) || bccomp((string) $existingQuantity, '0', 3) < 0) {
                $this->addError('cart', 'Jumlah barang di keranjang tidak valid. Periksa keranjang sebelum mencoba lagi.');

                return;
            }

            $updatedQuantity = bcadd((string) $existingQuantity, $quantity, 3);
            if (bccomp($updatedQuantity, (string) $product->stok, 3) > 0) {
                $skipped[] = $product->nama_barang.' (stok tidak mencukupi)';

                continue;
            }

            $nextCart[$productId] = (float) $updatedQuantity;
            $added[] = $product->nama_barang;
        }

        if ($added === []) {
            $this->addError('cart', 'Tidak ada material yang bisa dimasukkan. Periksa harga dan stok barang katalog.');

            return;
        }

        session()->put('customer_cart', $nextCart);
        session()->forget('customer_checkout_selection');

        $message = count($added).' material berhasil ditambahkan ke keranjang.';
        if ($skipped !== []) {
            $message .= ' Tidak ditambahkan: '.implode(', ', array_unique($skipped)).'.';
        }

        session()->flash('success', $message);
        $this->redirectRoute('customer.cart.index');
    }

    public function render()
    {
        return view('livewire.customer-material-calculator', [
            'jobs' => JenisPekerjaan::query()->where('aktif', true)->orderBy('nama')->get(),
        ])->extends('customer.layouts.app')->section('content');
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
            'works.required' => 'Tambahkan minimal satu jenis pekerjaan.',
            'works.*.jenis_pekerjaan_id.required' => 'Pilih jenis pekerjaan.',
            'works.*.jenis_pekerjaan_id.exists' => 'Jenis pekerjaan tidak aktif atau tidak tersedia.',
            'works.*.volume_input.required' => 'Masukkan luas atau volume pekerjaan.',
            'works.*.volume_input.gt' => 'Luas atau volume harus lebih besar dari nol.',
            'works.*.volume_input.max' => 'Maksimal luas atau volume adalah 10.000.',
            'works.*.tebal_cm.required' => 'Masukkan tebal cor.',
            'works.*.tebal_cm.gt' => 'Tebal cor harus lebih besar dari nol.',
            'works.*.tebal_cm.max' => 'Maksimal tebal cor adalah 100 cm.',
            'works.*.jumlah_lapis.required' => 'Masukkan jumlah lapis finishing.',
            'works.*.jumlah_lapis.min' => 'Jumlah lapis minimal 1.',
            'works.*.jumlah_lapis.max' => 'Jumlah lapis maksimal 10.',
        ];
    }
}
