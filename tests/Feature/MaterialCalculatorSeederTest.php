<?php

namespace Tests\Feature;

use App\Models\JenisPekerjaan;
use App\Models\KoefisienMaterial;
use App\Models\Persediaan;
use Database\Seeders\BuildingSupplyInventorySeeder;
use Database\Seeders\MaterialCalculatorSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MaterialCalculatorSeederTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('pegawai', function (Blueprint $table): void {
            $table->string('id_pegawai', 10)->primary();
        });
        Schema::create('sys_sequences', function (Blueprint $table): void {
            $table->string('sequence_key')->primary();
            $table->unsignedInteger('current_value')->default(0);
            $table->timestamp('updated_at')->nullable();
        });
        Schema::create('persediaan', function (Blueprint $table): void {
            $table->string('id_persediaan', 10)->primary();
            $table->string('id_pegawai', 10);
            $table->string('nama_barang', 100);
            $table->string('kategori_barang', 50)->nullable();
            $table->string('satuan', 20)->default('unit');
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
            $table->string('sumber')->default('');
            $table->timestamps();
        });

        \Illuminate\Support\Facades\DB::table('pegawai')->insert([
            'id_pegawai' => 'PGW0001',
        ]);
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('koefisien_material');
        Schema::dropIfExists('jenis_pekerjaan');
        Schema::dropIfExists('persediaan');
        Schema::dropIfExists('sys_sequences');
        Schema::dropIfExists('pegawai');

        parent::tearDown();
    }

    public function test_demo_seeders_add_mapped_work_types_idempotently_without_overwriting_existing_inventory(): void
    {
        Persediaan::query()->create([
            'id_persediaan' => 'BRG0001',
            'id_pegawai' => 'PGW0001',
            'nama_barang' => 'Semen Gresik 50 kg',
            'kategori_barang' => 'Semen',
            'satuan' => 'sak',
            'stok' => 17,
            'harga_jual' => 99000,
        ]);

        $inventorySeeder = new BuildingSupplyInventorySeeder();
        $calculatorSeeder = new MaterialCalculatorSeeder();

        $inventorySeeder->run();
        $calculatorSeeder->run();

        $firstInventoryCount = Persediaan::query()->count();
        $firstJobCount = JenisPekerjaan::query()->count();
        $firstCoefficientCount = KoefisienMaterial::query()->count();

        $inventorySeeder->run();
        $calculatorSeeder->run();

        $this->assertSame($firstInventoryCount, Persediaan::query()->count());
        $this->assertSame($firstJobCount, JenisPekerjaan::query()->count());
        $this->assertSame($firstCoefficientCount, KoefisienMaterial::query()->count());
        $this->assertSame(17, $firstJobCount);
        $this->assertSame(0, KoefisienMaterial::query()->whereNull('barang_id')->count());
        $this->assertDatabaseHas('persediaan', [
            'id_persediaan' => 'BRG0001',
            'stok' => 17,
            'harga_jual' => 99000,
        ]);
        $this->assertDatabaseHas('jenis_pekerjaan', [
            'nama' => 'Pemasangan plafon gypsum nonstruktural',
            'aktif' => true,
        ]);
        $this->assertDatabaseHas('jenis_pekerjaan', [
            'nama' => 'Waterproofing area basah',
            'aktif' => true,
        ]);
        $this->assertDatabaseHas('jenis_pekerjaan', [
            'nama' => 'Pasang keramik lantai 60 x 60 cm',
            'aktif' => true,
        ]);
        $this->assertDatabaseHas('jenis_pekerjaan', [
            'nama' => 'Pengecatan plafon interior',
            'aktif' => true,
        ]);
    }
}
