<?php

namespace Tests\Feature;

use App\Models\Coa;
use App\Models\JurnalUmum;
use App\Models\Owner;
use App\Models\Pegawai;
use App\Models\PenerimaanPembelian;
use App\Models\Penjualan;
use App\Models\Pembelian;
use App\Services\JournalAutoPostingService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class JurnalUmumManagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'detail_jurnal',
            'detail_penjualan',
            'detail_penerimaan_pembelian',
            'penerimaan_pembelian',
            'detail_pembelian',
            'pembelian',
            'customer_payments',
            'order_events',
            'penjualan',
            'sys_sequences',
            'jurnal_umum',
            'coa',
            'pegawai',
            'owner',
        ] as $table) {
            Schema::dropIfExists($table);
        }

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
            $table->string('nomor_jurnal', 30)->unique();
            $table->string('kode_akun', 10);
            $table->string('id_pembelian', 10)->nullable();
            $table->string('id_penjualan', 10)->nullable();
            $table->date('tanggal_jurnal');
            $table->string('no_akun', 10)->nullable();
            $table->string('nama_akun', 100)->nullable();
            $table->decimal('debit', 15, 2)->default(0);
            $table->decimal('kredit', 15, 2)->default(0);
            $table->text('keterangan')->nullable();
            $table->string('sumber_transaksi', 20);
            $table->decimal('total_debit', 15, 2)->default(0);
            $table->decimal('total_kredit', 15, 2)->default(0);
            $table->string('status_jurnal', 20);
            $table->string('source_event_key', 128)->nullable()->unique();
        });

        Schema::create('detail_jurnal', function (Blueprint $table): void {
            $table->increments('id_detail_jurnal');
            $table->integer('id_jurnal');
            $table->string('kode_akun', 10);
            $table->unsignedSmallInteger('urutan');
            $table->decimal('debit', 15, 2)->default(0);
            $table->decimal('kredit', 15, 2)->default(0);
            $table->text('keterangan')->nullable();
            $table->unique(['id_jurnal', 'urutan']);
        });

        Schema::create('sys_sequences', function (Blueprint $table): void {
            $table->string('sequence_key', 100)->primary();
            $table->unsignedInteger('current_value')->default(0);
            $table->timestamp('updated_at')->nullable();
        });

        Schema::create('penjualan', function (Blueprint $table): void {
            $table->string('id_penjualan', 10)->primary();
            $table->date('tanggal');
            $table->string('jenis_pengiriman', 20)->nullable();
            $table->string('status_pengiriman', 30);
            $table->string('status_pembayaran', 30);
            $table->string('metode_pembayaran', 30)->nullable();
            $table->decimal('biaya_pengiriman', 15, 2)->default(0);
        });

        Schema::create('customer_payments', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('id_penjualan', 10);
            $table->string('method', 30);
            $table->string('status', 30);
            $table->decimal('amount', 15, 2)->default(0);
            $table->timestamp('paid_at')->nullable();
        });

        Schema::create('order_events', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('id_penjualan', 10);
            $table->string('event_type', 30);
            $table->string('status', 30)->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('detail_penjualan', function (Blueprint $table): void {
            $table->increments('id_detail');
            $table->string('id_penjualan', 10);
            $table->decimal('harga_satuan', 15, 2);
            $table->decimal('jumlah_barang', 12, 3);
            $table->decimal('subtotal', 15, 2);
        });

        Schema::create('pembelian', function (Blueprint $table): void {
            $table->string('id_pembelian', 10)->primary();
            $table->string('id_supplier', 10);
            $table->string('id_pegawai', 10);
            $table->date('tanggal');
            $table->string('status_pengiriman', 30);
        });

        Schema::create('detail_pembelian', function (Blueprint $table): void {
            $table->increments('id_detail');
            $table->string('id_pembelian', 10);
            $table->string('id_persediaan', 10);
            $table->string('satuan', 20);
            $table->decimal('harga_beli', 15, 2);
            $table->decimal('jumlah_barang', 12, 3);
            $table->decimal('subtotal', 15, 2);
        });

        Schema::create('penerimaan_pembelian', function (Blueprint $table): void {
            $table->increments('id_penerimaan');
            $table->string('id_pembelian', 10);
            $table->string('id_pegawai', 10);
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('detail_penerimaan_pembelian', function (Blueprint $table): void {
            $table->increments('id_detail_penerimaan');
            $table->integer('id_penerimaan');
            $table->integer('id_detail_pembelian');
            $table->decimal('jumlah_datang', 15, 3);
        });

        $this->createAccounts();
    }

    protected function tearDown(): void
    {
        foreach ([
            'detail_jurnal',
            'detail_penjualan',
            'detail_penerimaan_pembelian',
            'penerimaan_pembelian',
            'detail_pembelian',
            'pembelian',
            'customer_payments',
            'order_events',
            'penjualan',
            'sys_sequences',
            'jurnal_umum',
            'coa',
            'pegawai',
            'owner',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        parent::tearDown();
    }

    public function test_owner_can_save_post_and_reverse_a_balanced_manual_journal(): void
    {
        $owner = $this->createOwner();

        $this->actingAs($owner, 'owner')
            ->get(route('owner.jurnal.create'))
            ->assertOk()
            ->assertSee('Tambah jurnal manual');

        $this->actingAs($owner, 'owner')
            ->post(route('owner.jurnal.store'), $this->manualJournalData())
            ->assertRedirect();

        $journal = JurnalUmum::query()->firstOrFail();
        $this->assertSame('DRAFT', $journal->status_jurnal);
        $this->assertSame('100.00', $journal->total_debit);
        $this->assertSame('100.00', $journal->total_kredit);

        $this->actingAs($owner, 'owner')
            ->patch(route('owner.jurnal.post', $journal))
            ->assertRedirect(route('owner.jurnal.show', $journal));

        $this->assertDatabaseHas('jurnal_umum', [
            'id_jurnal' => $journal->id_jurnal,
            'status_jurnal' => 'POSTED',
        ]);

        $this->actingAs($owner, 'owner')
            ->put(route('owner.jurnal.update', $journal), $this->manualJournalData())
            ->assertStatus(409);

        $this->actingAs($owner, 'owner')
            ->post(route('owner.jurnal.reverse', $journal))
            ->assertRedirect();

        $this->assertDatabaseCount('jurnal_umum', 2);
        $this->assertDatabaseHas('detail_jurnal', [
            'id_jurnal' => 2,
            'kode_akun' => '1000',
            'debit' => '0.00',
            'kredit' => '100.00',
        ]);
    }

    public function test_unbalanced_manual_journal_cannot_be_posted(): void
    {
        $owner = $this->createOwner();
        $data = $this->manualJournalData();
        $data['details'][1]['kredit'] = '99.00';

        $this->actingAs($owner, 'owner')
            ->post(route('owner.jurnal.store'), $data)
            ->assertRedirect();

        $journal = JurnalUmum::query()->firstOrFail();
        $this->actingAs($owner, 'owner')
            ->from(route('owner.jurnal.show', $journal))
            ->patch(route('owner.jurnal.post', $journal))
            ->assertSessionHasErrors('journal');

        $this->assertSame('DRAFT', $journal->fresh()->status_jurnal);
    }

    public function test_a_detail_line_cannot_have_both_debit_and_credit(): void
    {
        $owner = $this->createOwner();
        $data = $this->manualJournalData();
        $data['details'][0]['kredit'] = '1.00';

        $this->actingAs($owner, 'owner')
            ->from(route('owner.jurnal.create'))
            ->post(route('owner.jurnal.store'), $data)
            ->assertSessionHasErrors('details.0.debit');

        $this->assertDatabaseCount('jurnal_umum', 0);
    }

    public function test_employee_and_owner_share_journal_data_but_customers_have_no_journal_route(): void
    {
        $employee = Pegawai::query()->create([
            'id_pegawai' => 'PGW0001',
            'nama_pegawai' => 'Pegawai',
            'username' => 'pegawai',
            'password' => 'password-lama',
            'jabatan' => 'Pegawai',
        ]);

        $this->actingAs($employee, 'employee')
            ->get(route('employee.jurnal.index'))
            ->assertOk()
            ->assertSee('Jurnal Umum');

        $this->actingAs($employee, 'employee')
            ->post(route('employee.jurnal.store'), $this->manualJournalData())
            ->assertRedirect();
        $this->assertDatabaseCount('jurnal_umum', 1);

        $owner = $this->createOwner();
        $this->actingAs($owner, 'owner')
            ->get(route('owner.jurnal.index'))
            ->assertOk();

        Auth::forgetGuards();
        $this->get('/jurnal-umum')->assertNotFound();
        $this->get('/employee/jurnal-umum')->assertRedirect('/login');
    }

    public function test_received_purchase_is_posted_once_against_inventory_and_payable(): void
    {
        $purchase = Pembelian::query()->create([
            'id_pembelian' => 'PB26120001',
            'id_supplier' => 'SP0001',
            'id_pegawai' => 'PGW0001',
            'tanggal' => '2026-12-12',
            'status_pengiriman' => 'Diproses',
        ]);

        $detailId = DB::table('detail_pembelian')->insertGetId([
            'id_pembelian' => $purchase->id_pembelian,
            'id_persediaan' => 'BR0001',
            'satuan' => 'pcs',
            'harga_beli' => 40,
            'jumlah_barang' => 5,
            'subtotal' => 200,
        ]);

        $receipt = PenerimaanPembelian::query()->create([
            'id_pembelian' => $purchase->id_pembelian,
            'id_pegawai' => 'PGW0001',
            'catatan' => null,
        ]);
        DB::table('detail_penerimaan_pembelian')->insert([
            'id_penerimaan' => $receipt->id_penerimaan,
            'id_detail_pembelian' => $detailId,
            'jumlah_datang' => 3,
        ]);

        $service = app(JournalAutoPostingService::class);
        $journal = $service->postReceivedPurchase($receipt);
        $service->postReceivedPurchase($receipt);

        $this->assertNotNull($journal);
        $this->assertSame('POSTED', $journal->status_jurnal);
        $this->assertSame('120.00', $journal->total_debit);
        $this->assertDatabaseCount('jurnal_umum', 1);
        $this->assertDatabaseHas('jurnal_umum', [
            'id_pembelian' => $purchase->id_pembelian,
            'source_event_key' => 'purchase:received:'.$receipt->id_penerimaan,
        ]);
        $this->assertDatabaseHas('detail_jurnal', [
            'id_jurnal' => $journal->id_jurnal,
            'kode_akun' => '1200',
            'debit' => '120.00',
            'kredit' => '0.00',
        ]);
        $this->assertDatabaseHas('detail_jurnal', [
            'id_jurnal' => $journal->id_jurnal,
            'kode_akun' => '2000',
            'debit' => '0.00',
            'kredit' => '120.00',
        ]);
    }

    public function test_journal_posting_rolls_back_when_detail_persistence_fails(): void
    {
        $purchase = Pembelian::query()->create([
            'id_pembelian' => 'PB26120001',
            'id_supplier' => 'SP0001',
            'id_pegawai' => 'PGW0001',
            'tanggal' => '2026-12-12',
            'status_pengiriman' => 'Diproses',
        ]);
        $detailId = DB::table('detail_pembelian')->insertGetId([
            'id_pembelian' => $purchase->id_pembelian,
            'id_persediaan' => 'BR0001',
            'satuan' => 'pcs',
            'harga_beli' => 40,
            'jumlah_barang' => 5,
            'subtotal' => 200,
        ]);
        $receipt = PenerimaanPembelian::query()->create([
            'id_pembelian' => $purchase->id_pembelian,
            'id_pegawai' => 'PGW0001',
            'catatan' => null,
        ]);
        DB::table('detail_penerimaan_pembelian')->insert([
            'id_penerimaan' => $receipt->id_penerimaan,
            'id_detail_pembelian' => $detailId,
            'jumlah_datang' => 3,
        ]);

        $failureInjected = false;
        DB::listen(function (QueryExecuted $query) use (&$failureInjected): void {
            $sql = strtolower(ltrim($query->sql));
            if (
                ! $failureInjected
                && str_starts_with($sql, 'insert')
                && str_contains($sql, 'detail_jurnal')
            ) {
                $failureInjected = true;
                throw new \RuntimeException('Simulated detail journal write failure.');
            }
        });

        try {
            app(JournalAutoPostingService::class)->postReceivedPurchase($receipt);
            $this->fail('The simulated journal detail write failure was not raised.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('Simulated detail journal write failure.', $exception->getMessage());
        }

        $this->assertTrue($failureInjected);
        $this->assertDatabaseCount('jurnal_umum', 0);
        $this->assertDatabaseCount('detail_jurnal', 0);
    }

    public function test_completed_paid_cash_sale_is_posted_once_using_coa_roles(): void
    {
        $sale = Penjualan::query()->create([
            'id_penjualan' => 'PJ26120001',
            'tanggal' => '2026-12-03',
            'jenis_pengiriman' => 'ambil_di_toko',
            'status_pengiriman' => 'SELESAI',
            'status_pembayaran' => 'TERBAYAR',
            'metode_pembayaran' => 'store_cash',
            'biaya_pengiriman' => 5,
        ]);
        DB::table('detail_penjualan')->insert([
            'id_penjualan' => $sale->id_penjualan,
            'harga_satuan' => 95,
            'jumlah_barang' => 1,
            'subtotal' => 95,
        ]);

        $service = app(JournalAutoPostingService::class);
        $journal = $service->postCompletedSale($sale);
        $service->postCompletedSale($sale);

        $this->assertNotNull($journal);
        $this->assertSame('POSTED', $journal->status_jurnal);
        $this->assertSame('100.00', $journal->total_debit);
        $this->assertDatabaseCount('jurnal_umum', 1);
        $this->assertDatabaseHas('jurnal_umum', [
            'id_penjualan' => $sale->id_penjualan,
            'source_event_key' => 'sale:recognized:'.$sale->id_penjualan,
        ]);
        $this->assertDatabaseHas('detail_jurnal', [
            'id_jurnal' => $journal->id_jurnal,
            'kode_akun' => '1000',
            'debit' => '100.00',
            'kredit' => '0.00',
        ]);
        $this->assertDatabaseHas('detail_jurnal', [
            'id_jurnal' => $journal->id_jurnal,
            'kode_akun' => '4000',
            'debit' => '0.00',
            'kredit' => '100.00',
        ]);
    }

    public function test_incomplete_unpaid_and_cod_sales_are_not_journaled(): void
    {
        $sale = Penjualan::query()->create([
            'id_penjualan' => 'PJ26120002',
            'tanggal' => '2026-12-03',
            'jenis_pengiriman' => 'pengiriman',
            'status_pengiriman' => 'DALAM_PENGIRIMAN',
            'status_pembayaran' => 'MENUNGGU_PEMBAYARAN',
            'metode_pembayaran' => 'qris',
            'biaya_pengiriman' => 0,
        ]);
        DB::table('detail_penjualan')->insert([
            'id_penjualan' => $sale->id_penjualan,
            'harga_satuan' => 100,
            'jumlah_barang' => 1,
            'subtotal' => 100,
        ]);

        $journal = app(JournalAutoPostingService::class)->postCompletedSale($sale);

        $this->assertNull($journal);
        $this->assertDatabaseCount('jurnal_umum', 0);

        $codSale = Penjualan::query()->create([
            'id_penjualan' => 'PJ26120005',
            'tanggal' => '2026-12-03',
            'jenis_pengiriman' => 'pengiriman',
            'status_pengiriman' => 'SELESAI',
            'status_pembayaran' => 'TERBAYAR',
            'metode_pembayaran' => 'cod',
            'biaya_pengiriman' => 0,
        ]);
        DB::table('detail_penjualan')->insert([
            'id_penjualan' => $codSale->id_penjualan,
            'harga_satuan' => 100,
            'jumlah_barang' => 1,
            'subtotal' => 100,
        ]);
        DB::table('customer_payments')->insert([
            'id_penjualan' => $codSale->id_penjualan,
            'method' => 'cod',
            'status' => 'PAID',
            'amount' => 100,
            'paid_at' => now(),
        ]);

        $this->assertNull(app(JournalAutoPostingService::class)->postCompletedSale($codSale));
        $this->assertDatabaseCount('jurnal_umum', 0);
    }

    public function test_paid_qris_sale_uses_the_clearing_account_only_for_the_confirmed_amount(): void
    {
        $sale = Penjualan::query()->create([
            'id_penjualan' => 'PJ26120003',
            'tanggal' => '2026-12-03',
            'jenis_pengiriman' => 'pengiriman',
            'status_pengiriman' => 'SELESAI',
            'status_pembayaran' => 'TERBAYAR',
            'metode_pembayaran' => 'qris',
            'biaya_pengiriman' => 0,
        ]);
        DB::table('detail_penjualan')->insert([
            'id_penjualan' => $sale->id_penjualan,
            'harga_satuan' => 100,
            'jumlah_barang' => 1,
            'subtotal' => 100,
        ]);
        DB::table('customer_payments')->insert([
            'id_penjualan' => $sale->id_penjualan,
            'method' => 'qris',
            'status' => 'PAID',
            'amount' => 100,
            'paid_at' => '2026-12-03 09:00:00',
        ]);
        DB::table('order_events')->insert([
            'id_penjualan' => $sale->id_penjualan,
            'event_type' => 'DELIVERY_STATUS',
            'status' => 'SELESAI',
            'created_at' => '2026-12-04 12:00:00',
        ]);

        $journal = app(JournalAutoPostingService::class)->postCompletedSale($sale);

        $this->assertNotNull($journal);
        $this->assertSame('2026-12-04', $journal->tanggal_jurnal->toDateString());
        $this->assertDatabaseHas('detail_jurnal', [
            'id_jurnal' => $journal->id_jurnal,
            'kode_akun' => '1020',
            'debit' => '100.00',
            'kredit' => '0.00',
        ]);

        $mismatchedSale = Penjualan::query()->create([
            'id_penjualan' => 'PJ26120004',
            'tanggal' => '2026-12-03',
            'jenis_pengiriman' => 'pengiriman',
            'status_pengiriman' => 'SELESAI',
            'status_pembayaran' => 'TERBAYAR',
            'metode_pembayaran' => 'qris',
            'biaya_pengiriman' => 0,
        ]);
        DB::table('detail_penjualan')->insert([
            'id_penjualan' => $mismatchedSale->id_penjualan,
            'harga_satuan' => 100,
            'jumlah_barang' => 1,
            'subtotal' => 100,
        ]);
        DB::table('customer_payments')->insert([
            'id_penjualan' => $mismatchedSale->id_penjualan,
            'method' => 'qris',
            'status' => 'PAID',
            'amount' => 99,
            'paid_at' => now(),
        ]);

        $this->assertNull(app(JournalAutoPostingService::class)->postCompletedSale($mismatchedSale));
        $this->assertDatabaseCount('jurnal_umum', 1);
    }

    private function createAccounts(): void
    {
        foreach ([
            ['1000', 'Kas', 'Aset', 'DEBIT', 'cash'],
            ['1010', 'Bank', 'Aset', 'DEBIT', 'bank'],
            ['1020', 'Dana Dalam Proses Pembayaran Digital', 'Aset', 'DEBIT', 'digital_clearing'],
            ['1200', 'Persediaan Barang Dagang', 'Aset', 'DEBIT', 'inventory'],
            ['2000', 'Utang Usaha', 'Liabilitas', 'KREDIT', 'accounts_payable'],
            ['4000', 'Penjualan', 'Pendapatan', 'KREDIT', 'sales_revenue'],
        ] as [$code, $name, $type, $balance, $role]) {
            Coa::query()->create([
                'kode_akun' => $code,
                'nama_akun' => $name,
                'jenis_akun' => $type,
                'posisi_normal' => $balance,
                'is_active' => true,
                'peran_integrasi' => $role,
            ]);
        }
    }

    private function createOwner(): Owner
    {
        return Owner::query()->create([
            'nama_owner' => 'Owner Utama',
            'username' => 'owner-utama',
            'password' => 'password-lama',
        ]);
    }

    private function manualJournalData(): array
    {
        return [
            'tanggal_jurnal' => '2026-12-03',
            'keterangan' => 'Setoran kas',
            'details' => [
                ['kode_akun' => '1000', 'debit' => '100.00', 'kredit' => '0.00', 'keterangan' => 'Kas masuk'],
                ['kode_akun' => '4000', 'debit' => '0.00', 'kredit' => '100.00', 'keterangan' => 'Pendapatan'],
            ],
        ];
    }
}
