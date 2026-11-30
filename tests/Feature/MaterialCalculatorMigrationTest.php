<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MaterialCalculatorMigrationTest extends TestCase
{
    public function test_migration_resumes_after_partial_table_creation_without_dropping_tables(): void
    {
        Schema::create('persediaan', function (Blueprint $table): void {
            $table->string('id_persediaan', 10)->primary();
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
            $table->string('sumber')->default('SNI/AHSP, perlu diverifikasi');
            $table->timestamps();
        });

        $migration = require database_path('migrations/2026_11_26_000001_create_material_calculator_tables.php');
        $migration->up();
        $migration->up();

        $this->assertTrue(Schema::hasTable('penawaran'));
        $this->assertTrue(Schema::hasTable('penawaran_item'));
        $this->assertTrue(Schema::hasColumn('koefisien_material', 'barang_id'));
        $this->assertContains(
            'persediaan',
            array_column(Schema::getForeignKeys('koefisien_material'), 'foreign_table')
        );
    }
}
