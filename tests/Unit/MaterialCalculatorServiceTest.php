<?php

namespace Tests\Unit;

use App\Models\JenisPekerjaan;
use App\Models\KoefisienMaterial;
use App\Models\Persediaan;
use App\Services\MaterialCalculatorService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MaterialCalculatorServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('persediaan', function (Blueprint $table): void {
            $table->string('id_persediaan', 10)->primary();
            $table->string('nama_barang');
            $table->string('satuan', 20);
            $table->decimal('stok', 15, 3)->default(0);
            $table->decimal('harga_jual', 15, 2)->nullable();
            $table->decimal('isi_per_satuan_jual', 15, 6)->default(1);
            $table->decimal('ukuran_minimal_jual', 15, 6)->nullable();
        });
        Schema::create('jenis_pekerjaan', function (Blueprint $table): void {
            $table->id();
            $table->string('nama');
            $table->string('satuan_volume', 10);
            $table->boolean('butuh_tebal')->default(false);
            $table->boolean('butuh_lapis')->default(false);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });
        Schema::create('koefisien_material', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('jenis_pekerjaan_id');
            $table->string('nama_material');
            $table->string('barang_id', 10)->nullable();
            $table->decimal('koefisien', 15, 6)->nullable();
            $table->string('satuan_koefisien', 20);
            $table->decimal('persen_susut', 7, 3)->default(0);
            $table->boolean('per_lapis')->default(false);
            $table->timestamps();
        });
    }

    public function test_wall_for_twenty_square_metres_rounds_required_sale_units_up(): void
    {
        $wall = JenisPekerjaan::query()->create([
            'nama' => 'Dinding uji',
            'satuan_volume' => 'm2',
            'aktif' => true,
        ]);
        $brick = $this->product('BRG0001', 'Bata merah', 'pcs', '1');
        $cement = $this->product('BRG0002', 'Semen 40 kg', 'sak', '40');
        $sand = $this->product('BRG0003', 'Pasir', 'm3', '1');

        foreach ([
            [$brick, 'Bata merah', '70', 'biji'],
            [$cement, 'Semen', '11.5', 'kg'],
            [$sand, 'Pasir', '0.043', 'm3'],
        ] as [$product, $name, $coefficient, $unit]) {
            KoefisienMaterial::query()->create([
                'jenis_pekerjaan_id' => $wall->id,
                'nama_material' => $name,
                'barang_id' => $product->id_persediaan,
                'koefisien' => $coefficient,
                'satuan_koefisien' => $unit,
                'persen_susut' => '5',
            ]);
        }

        $result = app(MaterialCalculatorService::class)->calculate([[
            'jenis_pekerjaan_id' => $wall->id,
            'volume_input' => '20',
            'tebal_cm' => null,
            'jumlah_lapis' => null,
        ]]);
        $materials = collect($result['materials'])->keyBy('nama_material');

        $this->assertSame('1470.000000', $materials['Bata merah']['jumlah_hitung']);
        $this->assertSame('1470', $materials['Bata merah']['jumlah_dibulatkan']);
        $this->assertSame('241.500000', $materials['Semen']['jumlah_hitung']);
        $this->assertSame('7', $materials['Semen']['jumlah_dibulatkan']);
        $this->assertSame('0.903000', $materials['Pasir']['jumlah_hitung']);
        $this->assertSame('1', $materials['Pasir']['jumlah_dibulatkan']);
    }

    public function test_unmapped_material_is_reported_without_a_price_or_sale_quantity(): void
    {
        $job = JenisPekerjaan::query()->create([
            'nama' => 'Pengecatan uji',
            'satuan_volume' => 'm2',
            'aktif' => true,
        ]);
        KoefisienMaterial::query()->create([
            'jenis_pekerjaan_id' => $job->id,
            'nama_material' => 'Plamir',
            'barang_id' => null,
            'koefisien' => '0.1',
            'satuan_koefisien' => 'kg',
            'persen_susut' => '5',
        ]);

        $result = app(MaterialCalculatorService::class)->calculate([[
            'jenis_pekerjaan_id' => $job->id,
            'volume_input' => '10',
        ]]);
        $material = $result['materials'][0];

        $this->assertFalse($material['tersedia']);
        $this->assertSame('1.050000', $material['jumlah_hitung']);
        $this->assertSame('0.00', $material['subtotal']);
        $this->assertSame('0.00', $result['total']);
    }

    public function test_ceramic_demand_rounds_to_whole_tiles_before_whole_boxes(): void
    {
        $job = JenisPekerjaan::query()->create([
            'nama' => 'Keramik uji',
            'satuan_volume' => 'm2',
            'aktif' => true,
        ]);
        $product = $this->product('BRG0004', 'Keramik 40 x 40 cm', 'dus', '0.96');
        $product->update(['ukuran_minimal_jual' => '0.16']);
        KoefisienMaterial::query()->create([
            'jenis_pekerjaan_id' => $job->id,
            'nama_material' => 'Keramik',
            'barang_id' => $product->id_persediaan,
            'koefisien' => '1',
            'satuan_koefisien' => 'm2',
            'persen_susut' => '10',
        ]);

        $result = app(MaterialCalculatorService::class)->calculate([[
            'jenis_pekerjaan_id' => $job->id,
            'volume_input' => '1',
        ]]);
        $material = $result['materials'][0];

        $this->assertSame('1.100000', $material['jumlah_hitung']);
        $this->assertSame('2', $material['jumlah_dibulatkan']);
    }

    private function product(string $id, string $name, string $unit, string $factor): Persediaan
    {
        return Persediaan::query()->create([
            'id_persediaan' => $id,
            'nama_barang' => $name,
            'satuan' => $unit,
            'stok' => 99999,
            'harga_jual' => 100,
            'isi_per_satuan_jual' => $factor,
        ]);
    }
}
