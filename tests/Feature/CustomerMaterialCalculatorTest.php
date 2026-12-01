<?php

namespace Tests\Feature;

use App\Livewire\CustomerMaterialCalculator;
use App\Models\JenisPekerjaan;
use App\Models\KoefisienMaterial;
use App\Models\Persediaan;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class CustomerMaterialCalculatorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('koefisien_material');
        Schema::dropIfExists('jenis_pekerjaan');
        Schema::dropIfExists('persediaan');

        Schema::create('persediaan', function (Blueprint $table): void {
            $table->string('id_persediaan', 10)->primary();
            $table->string('id_pegawai', 10);
            $table->string('nama_barang', 100);
            $table->string('kategori_barang', 50)->nullable();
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
            $table->text('deskripsi')->nullable();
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
            $table->string('sumber')->default('Simulasi');
            $table->timestamps();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('koefisien_material');
        Schema::dropIfExists('jenis_pekerjaan');
        Schema::dropIfExists('persediaan');

        parent::tearDown();
    }

    public function test_customer_can_calculate_and_add_available_material_to_cart(): void
    {
        [$job] = $this->createCalculatorData(10);

        Livewire::test(CustomerMaterialCalculator::class)
            ->set('works.0.jenis_pekerjaan_id', $job->id)
            ->set('works.0.volume_input', '2')
            ->call('calculate')
            ->assertHasNoErrors()
            ->assertSee('Semen Simulasi')
            ->assertSee('Rp100.000')
            ->call('addToCart')
            ->assertHasNoErrors()
            ->assertRedirect(route('customer.cart.index'));

        $this->assertSame(2.0, session('customer_cart.BRG0001'));
    }

    public function test_customer_cannot_add_calculated_quantity_above_current_stock(): void
    {
        [$job] = $this->createCalculatorData(1);

        Livewire::test(CustomerMaterialCalculator::class)
            ->set('works.0.jenis_pekerjaan_id', $job->id)
            ->set('works.0.volume_input', '2')
            ->call('calculate')
            ->call('addToCart')
            ->assertHasErrors('cart');

        $this->assertNull(session('customer_cart'));
    }

    private function createCalculatorData(int $stock): array
    {
        $product = Persediaan::query()->create([
            'id_persediaan' => 'BRG0001',
            'id_pegawai' => 'PGW0001',
            'nama_barang' => 'Semen Simulasi',
            'kategori_barang' => 'Semen',
            'satuan' => 'sak',
            'stok' => $stock,
            'harga_jual' => 50000,
            'isi_per_satuan_jual' => 1,
        ]);
        $job = JenisPekerjaan::query()->create([
            'nama' => 'Pekerjaan Simulasi',
            'satuan_volume' => 'm2',
            'aktif' => true,
        ]);

        KoefisienMaterial::query()->create([
            'jenis_pekerjaan_id' => $job->id,
            'nama_material' => 'Semen',
            'barang_id' => $product->id_persediaan,
            'koefisien' => 1,
            'satuan_koefisien' => 'sak',
            'persen_susut' => 0,
            'sumber' => 'Simulasi',
        ]);

        return [$job, $product];
    }
}
