<?php

namespace Tests\Feature;

use App\Models\Coa;
use App\Models\Owner;
use App\Models\Pegawai;
use Database\Seeders\DefaultCoaSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CoaManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('customer_payments');
        Schema::dropIfExists('penjualan');
        Schema::dropIfExists('jurnal_umum');
        Schema::dropIfExists('coa');
        Schema::dropIfExists('pegawai');
        Schema::dropIfExists('owner');

        Schema::create('owner', function (Blueprint $table): void {
            $table->increments('id_owner');
            $table->string('nama_owner', 100);
            $table->string('username', 50)->unique();
            $table->string('password');
        });

        Schema::create('pegawai', function (Blueprint $table): void {
            $table->string('id_pegawai', 10)->primary();
            $table->string('nama_pegawai', 100);
            $table->string('username', 50)->unique();
            $table->string('password');
            $table->string('jabatan', 50)->nullable();
        });

        Schema::create('coa', function (Blueprint $table): void {
            $table->string('kode_akun', 10)->primary();
            $table->string('nama_akun', 100);
            $table->string('jenis_akun', 50);
            $table->string('posisi_normal', 6);
            $table->boolean('is_active')->default(true);
            $table->string('peran_integrasi', 32)->nullable()->unique();
        });

        Schema::create('jurnal_umum', function (Blueprint $table): void {
            $table->increments('id_jurnal');
            $table->string('kode_akun', 10)->nullable();
        });

        Schema::create('penjualan', function (Blueprint $table): void {
            $table->string('id_penjualan', 10)->primary();
            $table->string('status_pengiriman', 30);
            $table->string('jenis_pengiriman', 20);
        });

        Schema::create('customer_payments', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('id_penjualan', 10);
            $table->string('method', 30);
            $table->string('status', 30);
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('customer_payments');
        Schema::dropIfExists('penjualan');
        Schema::dropIfExists('jurnal_umum');
        Schema::dropIfExists('coa');
        Schema::dropIfExists('pegawai');
        Schema::dropIfExists('owner');

        parent::tearDown();
    }

    public function test_owner_can_create_edit_and_deactivate_an_account_without_deleting_it(): void
    {
        $owner = $this->createOwner();

        $this->actingAs($owner, 'owner')
            ->get(route('owner.coa.index'))
            ->assertOk()
            ->assertSee('Daftar Akun (COA)');

        $this->actingAs($owner, 'owner')
            ->get(route('owner.coa.create'))
            ->assertOk()
            ->assertSee('Tambah akun');

        $this->actingAs($owner, 'owner')
            ->post(route('owner.coa.store'), [
                'kode_akun' => '1000',
                'nama_akun' => 'Kas',
                'jenis_akun' => 'Aset',
                'posisi_normal' => 'DEBIT',
            ])
            ->assertRedirect(route('owner.coa.index'));

        $account = Coa::query()->findOrFail('1000');

        $this->actingAs($owner, 'owner')
            ->get(route('owner.coa.edit', $account))
            ->assertOk()
            ->assertSee('Kas');

        $this->actingAs($owner, 'owner')
            ->put(route('owner.coa.update', $account), [
                'nama_akun' => 'Kas Toko',
                'jenis_akun' => 'Aset',
                'posisi_normal' => 'DEBIT',
            ])
            ->assertRedirect(route('owner.coa.index'));

        $this->actingAs($owner, 'owner')
            ->patch(route('owner.coa.status', $account))
            ->assertRedirect(route('owner.coa.index'));

        $this->assertDatabaseHas('coa', [
            'kode_akun' => '1000',
            'nama_akun' => 'Kas Toko',
            'is_active' => false,
        ]);
    }

    public function test_account_code_must_be_unique_and_required_fields_are_validated(): void
    {
        $owner = $this->createOwner();

        Coa::query()->create([
            'kode_akun' => '1000',
            'nama_akun' => 'Kas',
            'jenis_akun' => 'Aset',
            'posisi_normal' => 'DEBIT',
            'is_active' => true,
        ]);

        $this->actingAs($owner, 'owner')
            ->from(route('owner.coa.create'))
            ->post(route('owner.coa.store'), [
                'kode_akun' => '1000',
                'nama_akun' => '',
                'jenis_akun' => 'Tidak Valid',
                'posisi_normal' => 'SALDO',
            ])
            ->assertSessionHasErrors([
                'kode_akun',
                'nama_akun',
                'jenis_akun',
                'posisi_normal',
            ]);
    }

    public function test_coa_management_requires_owner_authentication(): void
    {
        $this->get(route('owner.coa.index'))
            ->assertRedirect('/owner/login');
    }

    public function test_employee_can_manage_the_same_coa_records(): void
    {
        $employee = Pegawai::query()->create([
            'id_pegawai' => 'PGW0001',
            'nama_pegawai' => 'Pegawai',
            'username' => 'pegawai',
            'password' => 'password-lama',
            'jabatan' => 'Pegawai',
        ]);

        $this->actingAs($employee, 'employee')
            ->get(route('employee.coa.index'))
            ->assertOk()
            ->assertSee('Daftar Akun (COA)');

        $this->actingAs($employee, 'employee')
            ->post(route('employee.coa.store'), [
                'kode_akun' => '1000',
                'nama_akun' => 'Kas',
                'jenis_akun' => 'Aset',
                'posisi_normal' => 'DEBIT',
            ])
            ->assertRedirect(route('employee.coa.index'));

        $this->assertDatabaseHas('coa', ['kode_akun' => '1000', 'nama_akun' => 'Kas']);
    }

    public function test_default_accounts_are_seeded_idempotently_without_overwriting_existing_accounts(): void
    {
        Coa::query()->create([
            'kode_akun' => '1000',
            'nama_akun' => 'Kas Khusus',
            'jenis_akun' => 'Aset',
            'posisi_normal' => 'DEBIT',
            'is_active' => false,
        ]);

        $seeder = app(DefaultCoaSeeder::class);
        $seeder->run();
        $seeder->run();

        $this->assertDatabaseCount('coa', 7);
        $this->assertDatabaseHas('coa', [
            'kode_akun' => '1000',
            'nama_akun' => 'Kas Khusus',
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('coa', [
            'kode_akun' => '1020',
            'nama_akun' => 'Dana Dalam Proses Pembayaran Digital',
            'posisi_normal' => 'DEBIT',
        ]);
    }

    private function createOwner(): Owner
    {
        return Owner::query()->create([
            'nama_owner' => 'Owner Utama',
            'username' => 'owner-utama',
            'password' => 'password-lama',
        ]);
    }
}
