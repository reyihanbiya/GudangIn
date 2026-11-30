<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class MaterialCoefficientSettingsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('persediaan', function (Blueprint $table): void {
            $table->string('id_persediaan', 10)->primary();
            $table->string('nama_barang');
            $table->string('satuan', 20)->default('unit');
            $table->decimal('stok', 15, 3)->default(0);
            $table->decimal('harga_jual', 15, 2)->nullable();
            $table->decimal('isi_per_satuan_jual', 15, 6)->default(1);
            $table->decimal('ukuran_minimal_jual', 15, 6)->nullable();
        });
        Schema::create('jenis_pekerjaan', function (Blueprint $table): void {
            $table->id();
            $table->string('nama')->unique();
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
            $table->string('sumber');
            $table->timestamps();
        });
    }

    public function test_owner_settings_can_create_a_job_with_its_material_coefficient(): void
    {
        Livewire::test(\App\Livewire\MaterialCoefficientSettings::class)
            ->set('newJob.nama', 'Pasang pagar bata')
            ->set('newJob.satuan_volume', 'm2')
            ->set('newMaterials.0.nama_material', 'Semen')
            ->set('newMaterials.0.koefisien', '6.3')
            ->call('createJob')
            ->assertHasNoErrors()
            ->assertSee('Jenis pekerjaan dan koefisien material berhasil ditambahkan.');

        $this->assertDatabaseHas('jenis_pekerjaan', [
            'nama' => 'Pasang pagar bata',
            'satuan_volume' => 'm2',
            'aktif' => true,
        ]);
        $this->assertDatabaseHas('koefisien_material', [
            'nama_material' => 'Semen',
            'koefisien' => '6.300000',
            'satuan_koefisien' => 'kg',
            'persen_susut' => '5.000',
            'sumber' => 'SNI/AHSP, perlu diverifikasi',
        ]);
    }
}
