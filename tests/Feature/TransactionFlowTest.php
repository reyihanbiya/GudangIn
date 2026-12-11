<?php

namespace Tests\Feature;

use App\Models\DetailPenjualan;
use App\Models\Pegawai;
use App\Models\Pelanggan;
use App\Models\Pembelian;
use App\Models\Penjualan;
use App\Models\Persediaan;
use App\Models\Supplier;
use App\Models\XenditPayment;
use App\Services\ReceiptOcrService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class TransactionFlowTest extends TestCase
{
    use RefreshDatabase;

    private Pegawai $employee;

    private Pelanggan $customer;

    private Supplier $supplier;

    private Persediaan $product;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('pegawai', function (Blueprint $table): void {
            $table->string('id_pegawai', 10)->primary();
            $table->string('nama_pegawai', 100);
            $table->string('username', 50)->unique();
            $table->string('password');
            $table->string('jabatan', 50)->nullable();
        });

        Schema::create('pelanggan', function (Blueprint $table): void {
            $table->string('id_pelanggan', 10)->primary();
            $table->string('nama_pelanggan', 100);
            $table->string('alamat', 255)->nullable();
            $table->string('no_hp', 20)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
        });

        Schema::create('supplier', function (Blueprint $table): void {
            $table->string('id_supplier', 10)->primary();
            $table->string('nama_supplier', 100);
            $table->string('alamat', 255)->nullable();
            $table->string('no_hp', 20)->nullable();
        });

        Schema::create('persediaan', function (Blueprint $table): void {
            $table->string('id_persediaan', 10)->primary();
            $table->string('id_pegawai', 10);
            $table->string('nama_barang', 100);
            $table->string('kategori_barang', 50)->nullable();
            $table->string('satuan', 20)->default('unit');
            $table->decimal('stok', 15, 3)->default(0);
            $table->decimal('stok_minimum', 15, 3)->default(0);
            $table->decimal('harga_jual', 15, 2)->nullable();
        });

        Schema::create('penjualan', function (Blueprint $table): void {
            $table->string('id_penjualan', 10)->primary();
            $table->string('id_pengiriman', 10)->nullable()->unique();
            $table->string('id_pelanggan', 10);
            $table->string('id_pegawai', 10);
            $table->boolean('dikirim')->default(true);
            $table->date('tanggal');
            $table->string('jenis_pengiriman', 20)->default('pengiriman');
            $table->string('status_pengiriman', 30)->default('SELESAI');
            $table->string('status_pembayaran', 30)->default('TERBAYAR');
            $table->string('metode_pembayaran', 30)->nullable();
            $table->string('alamat_pengiriman', 500)->nullable();
            $table->string('nama_penerima', 100)->nullable();
            $table->string('telepon_penerima', 20)->nullable();
            $table->decimal('latitude_pengiriman', 10, 7)->nullable();
            $table->decimal('longitude_pengiriman', 10, 7)->nullable();
            $table->decimal('biaya_pengiriman', 15, 2)->default(0);
            $table->string('id_kurir', 10)->nullable();
            $table->timestamp('surat_jalan_dicetak_at')->nullable();
        });

        Schema::create('detail_penjualan', function (Blueprint $table): void {
            $table->increments('id_detail');
            $table->string('id_penjualan', 10);
            $table->string('id_persediaan', 10);
            $table->string('satuan', 20)->default('unit');
            $table->decimal('harga_satuan', 15, 2);
            $table->decimal('jumlah_barang', 15, 3);
            $table->decimal('subtotal', 15, 2)->storedAs('harga_satuan * jumlah_barang');
        });

        Schema::create('pembelian', function (Blueprint $table): void {
            $table->string('id_pembelian', 10)->primary();
            $table->string('id_supplier', 10);
            $table->string('id_pegawai', 10);
            $table->date('tanggal');
            $table->string('status_pengiriman', 30)->default('Diproses');
            $table->string('metode_pembayaran', 20)->default('Tunai');
            $table->date('tanggal_jatuh_tempo')->nullable();
            $table->date('tanggal_pembayaran')->nullable();
        });

        Schema::create('detail_pembelian', function (Blueprint $table): void {
            $table->increments('id_detail');
            $table->string('id_pembelian', 10);
            $table->string('id_persediaan', 10);
            $table->string('satuan', 20)->default('unit');
            $table->decimal('harga_beli', 15, 2);
            $table->decimal('jumlah_barang', 15, 3);
            $table->decimal('subtotal', 15, 2)->storedAs('harga_beli * jumlah_barang');
        });

        $this->employee = Pegawai::query()->create([
            'id_pegawai' => 'PGW0001',
            'nama_pegawai' => 'Pegawai Uji',
            'username' => 'pegawai-uji',
            'password' => 'secret-password',
            'jabatan' => 'Pegawai',
        ]);
        $this->customer = Pelanggan::query()->create([
            'id_pelanggan' => 'PLG0001',
            'nama_pelanggan' => 'Pelanggan Uji',
        ]);
        $this->supplier = Supplier::query()->create([
            'id_supplier' => 'SUP0001',
            'nama_supplier' => 'Supplier Uji',
        ]);
        $this->product = Persediaan::query()->create([
            'id_persediaan' => 'BRG0001',
            'id_pegawai' => $this->employee->id_pegawai,
            'nama_barang' => 'Semen',
            'satuan' => 'sak',
            'stok' => 5,
            'harga_jual' => 75000,
        ]);
    }

    public function test_supplier_payment_migration_defaults_legacy_purchases_to_cash(): void
    {
        Schema::dropIfExists('pembelian');
        Schema::create('pembelian', function (Blueprint $table): void {
            $table->string('id_pembelian', 10)->primary();
            $table->string('id_supplier', 10);
            $table->string('id_pegawai', 10);
            $table->date('tanggal');
            $table->string('status_pengiriman', 30)->default('Diproses');
        });
        DB::table('pembelian')->insert([
            'id_pembelian' => 'PB000099',
            'id_supplier' => 'SUP0001',
            'id_pegawai' => 'PGW0001',
            'tanggal' => today()->toDateString(),
            'status_pengiriman' => 'Diterima',
        ]);

        $migration = require database_path('migrations/2026_11_26_000001_add_supplier_payment_fields_to_pembelian.php');
        $migration->up();

        $this->assertTrue(Schema::hasColumn('pembelian', 'metode_pembayaran'));
        $this->assertTrue(Schema::hasColumn('pembelian', 'tanggal_jatuh_tempo'));
        $this->assertTrue(Schema::hasColumn('pembelian', 'tanggal_pembayaran'));
        $this->assertDatabaseHas('pembelian', [
            'id_pembelian' => 'PB000099',
            'metode_pembayaran' => 'Tunai',
            'tanggal_jatuh_tempo' => null,
            'tanggal_pembayaran' => null,
        ]);
    }

    public function test_minimum_stock_migration_defaults_existing_inventory_to_zero(): void
    {
        Schema::table('persediaan', function (Blueprint $table): void {
            $table->dropColumn('stok_minimum');
        });

        $migration = require database_path('migrations/2026_11_27_000001_add_minimum_stock_to_persediaan.php');
        $migration->up();

        $this->assertTrue(Schema::hasColumn('persediaan', 'stok_minimum'));
        $this->assertDatabaseHas('persediaan', [
            'id_persediaan' => $this->product->id_persediaan,
            'stok_minimum' => 0,
        ]);
    }

    public function test_sale_reduces_stock_and_persists_line_items(): void
    {
        $response = $this->actingAs($this->employee, 'employee')
            ->post(route('employee.penjualan.store'), [
                'id_pelanggan' => $this->customer->id_pelanggan,
                'tanggal' => today()->toDateString(),
                'items' => [[
                    'id_persediaan' => $this->product->id_persediaan,
                    'jumlah_barang' => 2,
                    'harga_satuan' => 75000,
                ]],
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('persediaan', [
            'id_persediaan' => $this->product->id_persediaan,
            'stok' => 3,
        ]);
        $this->assertDatabaseHas('detail_penjualan', [
            'id_persediaan' => $this->product->id_persediaan,
            'jumlah_barang' => 2,
            'satuan' => 'sak',
            'harga_satuan' => 75000,
        ]);
        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.penjualan.show', Penjualan::query()->firstOrFail()))
            ->assertSee('2 sak');
    }

    public function test_each_sale_gets_a_unique_shipping_id_and_appears_in_shipping_list(): void
    {
        foreach ([1, 2] as $quantity) {
            $this->actingAs($this->employee, 'employee')
                ->post(route('employee.penjualan.store'), [
                    'id_pelanggan' => $this->customer->id_pelanggan,
                    'tanggal' => today()->toDateString(),
                    'items' => [[
                        'id_persediaan' => $this->product->id_persediaan,
                        'jumlah_barang' => $quantity,
                        'harga_satuan' => 75000,
                    ]],
                ])
                ->assertRedirect();
        }

        $transactions = Penjualan::query()->orderBy('id_penjualan')->get();
        $shippingIds = $transactions->pluck('id_pengiriman');

        $this->assertCount(2, $shippingIds->unique());
        $this->assertStringStartsWith('PNG', $shippingIds[0]);
        $this->assertStringStartsWith('PNG', $shippingIds[1]);

        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.pengiriman.index'))
            ->assertOk()
            ->assertSee($shippingIds[0])
            ->assertSee($shippingIds[1])
            ->assertSee('action-print', false)
            ->assertSee('action-edit', false)
            ->assertSee('action-delete', false)
            ->assertSee('M2.5 6h12v11h-12z', false)
            ->assertSee('aria-label="Hapus transaksi"', false);

        $response = $this->actingAs($this->employee, 'employee')
            ->get(route('employee.pengiriman.pdf', $transactions[0]));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', $response->headers->get('content-type'));
    }

    public function test_migration_assigns_shipping_ids_to_existing_sales(): void
    {
        Penjualan::query()->create([
            'id_penjualan' => 'PJ260001',
            'id_pelanggan' => $this->customer->id_pelanggan,
            'id_pegawai' => $this->employee->id_pegawai,
            'tanggal' => today()->toDateString(),
        ]);

        $migration = require database_path('migrations/2026_11_20_000000_add_id_pengiriman_to_penjualan_table.php');
        $migration->up();

        $this->assertDatabaseHas('penjualan', [
            'id_penjualan' => 'PJ260001',
            'id_pengiriman' => 'PNG0001',
        ]);
    }

    public function test_purchase_form_does_not_show_delivery_status_field(): void
    {
        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.pembelian.create'))
            ->assertOk()
            ->assertDontSee('Metode bayar')
            ->assertDontSee('Jatuh tempo')
            ->assertDontSee('Perbandingan harga beli terakhir')
            ->assertDontSee('Status pengiriman');
    }

    public function test_purchase_form_recommends_items_using_minimum_stock_and_recent_sales(): void
    {
        $this->product->update([
            'stok' => 5,
            'stok_minimum' => 10,
        ]);
        Persediaan::query()->create([
            'id_persediaan' => 'BRG0002',
            'id_pegawai' => $this->employee->id_pegawai,
            'nama_barang' => 'Pasir',
            'satuan' => 'kg',
            'stok' => 10,
            'stok_minimum' => 10,
            'harga_jual' => 10000,
        ]);
        Persediaan::query()->create([
            'id_persediaan' => 'BRG0003',
            'id_pegawai' => $this->employee->id_pegawai,
            'nama_barang' => 'Paku',
            'satuan' => 'kg',
            'stok' => 2,
            'stok_minimum' => 8,
            'harga_jual' => 5000,
        ]);
        Penjualan::query()->create([
            'id_penjualan' => 'PJ000001',
            'id_pelanggan' => $this->customer->id_pelanggan,
            'id_pegawai' => $this->employee->id_pegawai,
            'tanggal' => today()->subDays(29)->toDateString(),
        ]);
        DetailPenjualan::query()->create([
            'id_penjualan' => 'PJ000001',
            'id_persediaan' => $this->product->id_persediaan,
            'satuan' => $this->product->satuan,
            'harga_satuan' => 75000,
            'jumlah_barang' => 4,
        ]);
        Penjualan::query()->create([
            'id_penjualan' => 'PJ000002',
            'id_pelanggan' => $this->customer->id_pelanggan,
            'id_pegawai' => $this->employee->id_pegawai,
            'tanggal' => today()->subDays(10)->toDateString(),
        ]);
        DetailPenjualan::query()->create([
            'id_penjualan' => 'PJ000002',
            'id_persediaan' => $this->product->id_persediaan,
            'satuan' => $this->product->satuan,
            'harga_satuan' => 75000,
            'jumlah_barang' => 10,
        ]);
        Penjualan::query()->create([
            'id_penjualan' => 'PJ000003',
            'id_pelanggan' => $this->customer->id_pelanggan,
            'id_pegawai' => $this->employee->id_pegawai,
            'tanggal' => today()->subDays(30)->toDateString(),
        ]);
        DetailPenjualan::query()->create([
            'id_penjualan' => 'PJ000003',
            'id_persediaan' => $this->product->id_persediaan,
            'satuan' => $this->product->satuan,
            'harga_satuan' => 75000,
            'jumlah_barang' => 100,
        ]);

        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.pembelian.create'))
            ->assertOk()
            ->assertSee('Rekomendasi restock')
            ->assertSee('Ada 2 barang')
            ->assertSee('data-product-id="BRG0001"', false)
            ->assertDontSee('data-product-id="BRG0002"', false)
            ->assertSee('data-sold-in-thirty-days="14.000"', false)
            ->assertSee('value="9.000"', false)
            ->assertSee('data-product-id="BRG0003"', false)
            ->assertSee('value="6.000"', false)
            ->assertSee('Terjual 30 hari')
            ->assertSee('14', false);
    }

    public function test_purchase_index_shows_color_coded_delivery_status_badges(): void
    {
        foreach ([
            ['PB000001', 'Diproses'],
            ['PB000002', 'Diterima'],
            ['PB000003', 'Dibatalkan'],
        ] as [$id, $status]) {
            Pembelian::query()->create([
                'id_pembelian' => $id,
                'id_supplier' => $this->supplier->id_supplier,
                'id_pegawai' => $this->employee->id_pegawai,
                'tanggal' => today()->toDateString(),
                'status_pengiriman' => $status,
            ]);
        }

        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.pembelian.index'))
            ->assertOk()
            ->assertSee('css/purchase.css')
            ->assertSee('Detail pembelian')
            ->assertDontSee('purchase-detail-actions')
            ->assertSee('purchase-action-cell')
            ->assertSee('purchase-status-pending')
            ->assertSee('purchase-status-received')
            ->assertSee('purchase-status-cancelled')
            ->assertSee('Menunggu')
            ->assertSee('Diterima')
            ->assertSee('Dibatalkan')
            ->assertDontSee('Total hutang')
            ->assertDontSee('Tandai lunas');
    }

    public function test_purchase_index_filters_results_and_keeps_filters_in_pagination(): void
    {
        for ($number = 1; $number <= 11; $number++) {
            Pembelian::query()->create([
                'id_pembelian' => sprintf('PB%06d', $number),
                'id_supplier' => $this->supplier->id_supplier,
                'id_pegawai' => $this->employee->id_pegawai,
                'tanggal' => today()->toDateString(),
                'status_pengiriman' => 'Diproses',
            ]);
        }

        Pembelian::query()->create([
            'id_pembelian' => 'PB000099',
            'id_supplier' => $this->supplier->id_supplier,
            'id_pegawai' => $this->employee->id_pegawai,
            'tanggal' => today()->toDateString(),
            'status_pengiriman' => 'Diterima',
        ]);
        Pembelian::query()->create([
            'id_pembelian' => 'PB000100',
            'id_supplier' => $this->supplier->id_supplier,
            'id_pegawai' => $this->employee->id_pegawai,
            'tanggal' => today()->subDay()->toDateString(),
            'status_pengiriman' => 'Diproses',
        ]);

        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.pembelian.index', [
                'search' => 'PB',
                'from' => today()->toDateString(),
                'to' => today()->toDateString(),
                'status' => 'Diproses',
                'supplier' => $this->supplier->id_supplier,
            ]))
            ->assertOk()
            ->assertSee('data-purchase-filter-form', false)
            ->assertSee('requestSubmit()', false)
            ->assertSee('Menampilkan 1-10')
            ->assertSee('dari 11 pembelian')
            ->assertSee('Status: Menunggu')
            ->assertSee('Supplier: Supplier Uji')
            ->assertSee('search=PB')
            ->assertSee('page=2')
            ->assertDontSee('PB000099')
            ->assertDontSee('PB000100');

        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.pembelian.index', ['search' => 'Supplier Uji']))
            ->assertOk()
            ->assertSee('PB000011')
            ->assertSee('Pencarian: Supplier Uji');
    }

    public function test_purchase_order_preview_has_pdf_and_excel_actions(): void
    {
        $purchase = Pembelian::query()->create([
            'id_pembelian' => 'PB000101',
            'id_supplier' => $this->supplier->id_supplier,
            'id_pegawai' => $this->employee->id_pegawai,
            'tanggal' => today()->toDateString(),
            'status_pengiriman' => 'Diproses',
        ]);
        $purchase->detailPembelian()->create([
            'id_persediaan' => $this->product->id_persediaan,
            'satuan' => 'sak',
            'harga_beli' => 62000,
            'jumlah_barang' => 100,
        ]);

        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.pembelian.purchase-order', $purchase))
            ->assertOk()
            ->assertSee('Purchase order')
            ->assertSee('PB000101')
            ->assertSee('Semen')
            ->assertSee('Rp 6.200.000')
            ->assertSee('Unduh PO (PDF)')
            ->assertSee('Ekspor daftar (Excel)')
            ->assertDontSee('Kirim ke supplier')
            ->assertDontSee('wa.me');
    }

    public function test_purchase_order_can_be_downloaded_as_pdf(): void
    {
        $purchase = Pembelian::query()->create([
            'id_pembelian' => 'PB000102',
            'id_supplier' => $this->supplier->id_supplier,
            'id_pegawai' => $this->employee->id_pegawai,
            'tanggal' => today()->toDateString(),
            'status_pengiriman' => 'Diproses',
        ]);
        $purchase->detailPembelian()->create([
            'id_persediaan' => $this->product->id_persediaan,
            'satuan' => 'sak',
            'harga_beli' => 62000,
            'jumlah_barang' => 2,
        ]);

        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.pembelian.purchase-order.download', $purchase))
            ->assertOk()
            ->assertDownload('PO-PB000102.pdf');
    }

    public function test_purchase_export_includes_all_matching_rows_and_respects_filters(): void
    {
        $this->supplier->update(['nama_supplier' => '=HYPERLINK("https://example.test","Supplier")']);

        for ($number = 1; $number <= 11; $number++) {
            Pembelian::query()->create([
                'id_pembelian' => sprintf('PB%06d', $number),
                'id_supplier' => $this->supplier->id_supplier,
                'id_pegawai' => $this->employee->id_pegawai,
                'tanggal' => today()->toDateString(),
                'status_pengiriman' => 'Diproses',
            ]);
        }
        Pembelian::query()->create([
            'id_pembelian' => 'PB000099',
            'id_supplier' => $this->supplier->id_supplier,
            'id_pegawai' => $this->employee->id_pegawai,
            'tanggal' => today()->toDateString(),
            'status_pengiriman' => 'Diterima',
        ]);

        $response = $this->actingAs($this->employee, 'employee')
            ->get(route('employee.pembelian.export', ['status' => 'Diproses']));

        $response->assertOk()
            ->assertDownload('daftar-pembelian-'.today()->format('Ymd').'.xlsx')
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $contents = $response->streamedContent();

        $this->assertStringStartsWith('PK', $contents);
        $temporaryPath = tempnam(sys_get_temp_dir(), 'purchase-test-');
        $this->assertNotFalse($temporaryPath);

        try {
            file_put_contents($temporaryPath, $contents);
            $archive = new \ZipArchive;
            $this->assertSame(true, $archive->open($temporaryPath));
            $sheet = $archive->getFromName('xl/worksheets/sheet1.xml');
            $archive->close();

            $this->assertIsString($sheet);
            $this->assertStringContainsString('PB000011', $sheet);
            $this->assertStringNotContainsString('PB000099', $sheet);
            $this->assertStringContainsString('=HYPERLINK', $sheet);
            $this->assertStringNotContainsString('<f', $sheet);
        } finally {
            if (is_string($temporaryPath) && is_file($temporaryPath)) {
                unlink($temporaryPath);
            }
        }
    }

    public function test_purchase_actions_support_edit_delete_and_receive_without_detail_action(): void
    {
        $purchase = Pembelian::query()->create([
            'id_pembelian' => 'PB000001',
            'id_supplier' => $this->supplier->id_supplier,
            'id_pegawai' => $this->employee->id_pegawai,
            'tanggal' => today()->toDateString(),
            'status_pengiriman' => 'Diproses',
        ]);
        $purchase->detailPembelian()->create([
            'id_persediaan' => $this->product->id_persediaan,
            'satuan' => 'sak',
            'harga_beli' => 60000,
            'jumlah_barang' => 4,
        ]);

        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.pembelian.index'))
            ->assertOk()
            ->assertSee('Ubah')
            ->assertSee('Hapus')
            ->assertSee('Terima')
            ->assertSee('Menunggu')
            ->assertSee('Dipesan')
            ->assertSee('Datang')
            ->assertSee('Sisa')
            ->assertSee('Detail pembelian')
            ->assertDontSee('>Detail<');

        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.pembelian.details'))
            ->assertOk()
            ->assertSee('Detail pembelian')
            ->assertSee('Semen')
            ->assertSee('PB000001');

        $this->actingAs($this->employee, 'employee')
            ->put(route('employee.pembelian.update', $purchase), [
                'id_supplier' => $this->supplier->id_supplier,
                'tanggal' => today()->toDateString(),
                'items' => [[
                    'id_persediaan' => $this->product->id_persediaan,
                    'jumlah_barang' => 6,
                    'harga_beli' => 55000,
                ]],
            ])
            ->assertRedirect(route('employee.pembelian.index'));

        $this->assertDatabaseHas('detail_pembelian', [
            'id_pembelian' => $purchase->id_pembelian,
            'jumlah_barang' => 6,
            'harga_beli' => 55000,
        ]);

        $this->actingAs($this->employee, 'employee')
            ->delete(route('employee.pembelian.destroy', $purchase))
            ->assertRedirect(route('employee.pembelian.index'));

        $this->assertDatabaseMissing('pembelian', [
            'id_pembelian' => $purchase->id_pembelian,
        ]);
    }

    public function test_purchase_can_receive_multiple_partial_deliveries_until_complete(): void
    {
        $purchase = Pembelian::query()->create([
            'id_pembelian' => 'PB000021',
            'id_supplier' => $this->supplier->id_supplier,
            'id_pegawai' => $this->employee->id_pegawai,
            'tanggal' => today()->toDateString(),
            'status_pengiriman' => 'Diproses',
        ]);
        $detail = $purchase->detailPembelian()->create([
            'id_persediaan' => $this->product->id_persediaan,
            'satuan' => 'sak',
            'harga_beli' => 60000,
            'jumlah_barang' => 10,
        ]);

        $this->actingAs($this->employee, 'employee')
            ->patch(route('employee.pembelian.receive', $purchase), [
                'items' => [$detail->id_detail => ['jumlah_datang' => 4]],
                'catatan' => '4 sak datang, sisanya menyusul Senin',
            ])
            ->assertRedirect(route('employee.pembelian.index'));

        $this->assertDatabaseHas('pembelian', [
            'id_pembelian' => $purchase->id_pembelian,
            'status_pengiriman' => 'Diproses',
        ]);
        $this->assertDatabaseHas('persediaan', [
            'id_persediaan' => $this->product->id_persediaan,
            'stok' => 9,
        ]);
        $this->assertDatabaseHas('penerimaan_pembelian', [
            'id_pembelian' => $purchase->id_pembelian,
            'catatan' => '4 sak datang, sisanya menyusul Senin',
        ]);
        $this->assertDatabaseHas('detail_penerimaan_pembelian', [
            'id_detail_pembelian' => $detail->id_detail,
            'jumlah_datang' => 4,
        ]);
        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.pembelian.edit', $purchase))
            ->assertNotFound();

        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.pembelian.index'))
            ->assertOk()
            ->assertSee('Backorder')
            ->assertSee('4 sak datang, sisanya menyusul Senin');
        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.persediaan.stock-card', $this->product))
            ->assertOk()
            ->assertSee($purchase->id_pembelian)
            ->assertSee('4 sak');

        $this->actingAs($this->employee, 'employee')
            ->patch(route('employee.pembelian.receive', $purchase), [
                'items' => [$detail->id_detail => ['jumlah_datang' => 6]],
                'catatan' => 'Sisa 6 sak diterima',
            ])
            ->assertRedirect(route('employee.pembelian.index'));

        $this->assertDatabaseHas('pembelian', [
            'id_pembelian' => $purchase->id_pembelian,
            'status_pengiriman' => 'Diterima',
        ]);
        $this->assertDatabaseHas('persediaan', [
            'id_persediaan' => $this->product->id_persediaan,
            'stok' => 15,
        ]);
        $this->assertDatabaseCount('penerimaan_pembelian', 2);
        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.persediaan.stock-card', $this->product))
            ->assertOk()
            ->assertSee('4 sak')
            ->assertSee('6 sak');
    }

    public function test_partial_receipt_rejects_overdelivery_and_delete_reverses_only_arrived_stock(): void
    {
        $purchase = Pembelian::query()->create([
            'id_pembelian' => 'PB000022',
            'id_supplier' => $this->supplier->id_supplier,
            'id_pegawai' => $this->employee->id_pegawai,
            'tanggal' => today()->toDateString(),
            'status_pengiriman' => 'Diproses',
        ]);
        $detail = $purchase->detailPembelian()->create([
            'id_persediaan' => $this->product->id_persediaan,
            'satuan' => 'sak',
            'harga_beli' => 60000,
            'jumlah_barang' => 5,
        ]);

        $this->actingAs($this->employee, 'employee')
            ->patch(route('employee.pembelian.receive', $purchase), [
                'items' => [$detail->id_detail => ['jumlah_datang' => 6]],
            ])
            ->assertSessionHasErrors("items.{$detail->id_detail}.jumlah_datang");
        $this->assertDatabaseCount('penerimaan_pembelian', 0);
        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.pembelian.index'))
            ->assertOk()
            ->assertSee('data-open-after-validation', false)
            ->assertSee('value="6"', false);

        $this->actingAs($this->employee, 'employee')
            ->patch(route('employee.pembelian.receive', $purchase), [
                'items' => [$detail->id_detail => ['jumlah_datang' => 2]],
            ])
            ->assertRedirect(route('employee.pembelian.index'));
        $this->assertDatabaseHas('persediaan', [
            'id_persediaan' => $this->product->id_persediaan,
            'stok' => 7,
        ]);

        $this->actingAs($this->employee, 'employee')
            ->delete(route('employee.pembelian.destroy', $purchase))
            ->assertRedirect(route('employee.pembelian.index'));
        $this->assertDatabaseHas('persediaan', [
            'id_persediaan' => $this->product->id_persediaan,
            'stok' => 5,
        ]);
        $this->assertDatabaseCount('penerimaan_pembelian', 0);
        $this->assertDatabaseCount('detail_penerimaan_pembelian', 0);
    }

    public function test_sale_accepts_fractional_quantities_in_inventory_unit(): void
    {
        $this->product->update(['satuan' => 'kg', 'stok' => 2.5]);

        $response = $this->actingAs($this->employee, 'employee')
            ->post(route('employee.penjualan.store'), [
                'id_pelanggan' => $this->customer->id_pelanggan,
                'tanggal' => today()->toDateString(),
                'items' => [[
                    'id_persediaan' => $this->product->id_persediaan,
                    'jumlah_barang' => '0.750',
                    'harga_satuan' => 12500,
                ]],
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('detail_penjualan', [
            'id_persediaan' => $this->product->id_persediaan,
            'jumlah_barang' => '0.750',
            'satuan' => 'kg',
        ]);
        $this->assertDatabaseHas('persediaan', [
            'id_persediaan' => $this->product->id_persediaan,
            'stok' => '1.750',
            'satuan' => 'kg',
        ]);
        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.penjualan.show', Penjualan::query()->firstOrFail()))
            ->assertSee('0,75 kg');
    }

    public function test_employee_can_view_and_print_a_delivery_note_with_persistent_status(): void
    {
        $transaction = Penjualan::query()->create([
            'id_penjualan' => 'PJ26110001',
            'id_pengiriman' => 'PNG0008',
            'id_pelanggan' => $this->customer->id_pelanggan,
            'id_pegawai' => $this->employee->id_pegawai,
            'tanggal' => today()->toDateString(),
        ]);
        DetailPenjualan::query()->create([
            'id_penjualan' => $transaction->id_penjualan,
            'id_persediaan' => $this->product->id_persediaan,
            'satuan' => 'sak',
            'harga_satuan' => 75000,
            'jumlah_barang' => 3,
        ]);

        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.penjualan.history'))
            ->assertOk()
            ->assertSee('Aksi')
            ->assertSee('Kategori')
            ->assertSee('Penjualan')
            ->assertDontSee('Ekspor PDF');

        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.pengiriman.index'))
            ->assertOk()
            ->assertSee('Pelanggan Uji')
            ->assertSee('Surat Jalan')
            ->assertSee('aria-label="Lihat surat jalan"', false)
            ->assertSee('aria-label="Unduh surat jalan"', false)
            ->assertSee('aria-label="Ubah transaksi"', false)
            ->assertSee('aria-label="Hapus transaksi"', false)
            ->assertSee('Siap dikirim')
            ->assertDontSee('Ekspor PDF')
            ->assertSee(route('employee.penjualan.delivery-note.preview', $transaction), false);

        $previewResponse = $this->actingAs($this->employee, 'employee')
            ->get(route('employee.penjualan.delivery-note.preview', $transaction));

        $previewResponse->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('inline;', $previewResponse->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF-', $previewResponse->getContent());
        $this->assertNull($transaction->fresh()->surat_jalan_dicetak_at);

        $response = $this->actingAs($this->employee, 'employee')
            ->post(route('employee.pengiriman.print', $transaction));

        $response->assertOk()
            ->assertHeader('content-type', 'application/pdf')
            ->assertHeader('content-disposition', 'attachment; filename="surat-jalan-PNG0008.pdf"');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertNotNull($transaction->fresh()->surat_jalan_dicetak_at);
        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.pengiriman.index'))
            ->assertOk()
            ->assertSee('Sudah dikirim')
            ->assertSee('class="status-badge status-success"', false)
            ->assertSee('color:#1f6b3a;background:#dff3e5', false)
            ->assertDontSee('Siap dikirim');
    }

    public function test_cashier_can_create_customer_with_shipping_address_during_checkout(): void
    {
        $this->fakeXenditPayment();

        $response = $this->actingAs($this->employee, 'employee')
            ->post(route('employee.penjualan.cashier.store'), [
                'metode_pembayaran' => 'qris',
                'dikirim' => 'ya',
                'pelanggan_baru' => [
                    'nama_pelanggan' => 'Pelanggan Kasir',
                    'no_hp' => '08123456789',
                    'alamat' => 'Jl. Contoh No. 10',
                ],
                'tanggal' => today()->toDateString(),
                'items' => [[
                    'id_persediaan' => $this->product->id_persediaan,
                    'jumlah_barang' => 1,
                    'harga_satuan' => 75000,
                ]],
            ]);

        $customer = Pelanggan::query()->where('nama_pelanggan', 'Pelanggan Kasir')->firstOrFail();
        $payment = XenditPayment::query()->firstOrFail();
        $response->assertRedirect(route('employee.penjualan.payment.show', $payment));
        $this->assertSame('08123456789', $customer->no_hp);
        $this->assertSame('Jl. Contoh No. 10', $customer->alamat);
        $this->assertSame('PENDING', $payment->status);
        $this->assertSame('75000.00', $payment->amount);
        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.penjualan.payment.show', $payment))
            ->assertOk()
            ->assertSee('Bayar dengan QRIS')
            ->assertSee('Rp75.000')
            ->assertSee('qris-code');
        $this->assertDatabaseCount('penjualan', 0);
        $this->assertDatabaseHas('persediaan', [
            'id_persediaan' => $this->product->id_persediaan,
            'stok' => 4,
        ]);

        $this->postJson(route('xendit.webhook'), [
            'event' => 'payment.capture',
            'data' => ['payment_request_id' => $payment->payment_request_id],
        ], ['x-callback-token' => 'invalid-token'])->assertUnauthorized();

        $this->postJson(route('xendit.webhook'), [
            'event' => 'payment.capture',
            'data' => [
                'payment_request_id' => $payment->payment_request_id,
                'payment_id' => 'py_test_1',
                'reference_id' => $payment->reference_id,
                'request_amount' => 75000,
                'currency' => 'IDR',
                'status' => 'SUCCEEDED',
            ],
        ], ['x-callback-token' => 'test-webhook-token'])->assertOk();

        $sale = Penjualan::query()->firstOrFail();
        $this->assertSame($customer->id_pelanggan, $sale->id_pelanggan);
        $this->assertSame('qris', $sale->metode_pembayaran);
        $this->assertSame('TERBAYAR', $sale->status_pembayaran);
        $this->assertDatabaseHas('detail_penjualan', [
            'id_penjualan' => $sale->id_penjualan,
            'harga_satuan' => 75000,
            'jumlah_barang' => 1,
        ]);
        $this->assertDatabaseHas('xendit_payments', [
            'id' => $payment->id,
            'status' => 'SUCCEEDED',
            'id_penjualan' => $sale->id_penjualan,
        ]);

        $this->postJson(route('xendit.webhook'), [
            'event' => 'payment.capture',
            'data' => [
                'payment_request_id' => $payment->payment_request_id,
                'payment_id' => 'py_test_1',
                'reference_id' => $payment->reference_id,
                'request_amount' => 75000,
                'currency' => 'IDR',
                'status' => 'SUCCEEDED',
            ],
        ], ['x-callback-token' => 'test-webhook-token'])->assertOk();
        $this->assertDatabaseCount('penjualan', 1);
        $this->assertDatabaseHas('persediaan', [
            'id_persediaan' => $this->product->id_persediaan,
            'stok' => 4,
        ]);

        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.pelanggan.index'))
            ->assertSee('Pelanggan Kasir')
            ->assertSee('Jl. Contoh No. 10');
    }

    public function test_simulated_checkout_never_calls_xendit_and_only_creates_sale_after_simulation_button(): void
    {
        config(['services.xendit.simulation' => true]);
        Http::fake();

        $response = $this->actingAs($this->employee, 'employee')
            ->post(route('employee.penjualan.cashier.store'), [
                'metode_pembayaran' => 'qris',
                'dikirim' => 'ya',
                'pelanggan_baru' => [
                    'nama_pelanggan' => 'Pelanggan Simulasi',
                    'alamat' => 'Jl. Simulasi No. 1',
                ],
                'tanggal' => today()->toDateString(),
                'items' => [[
                    'id_persediaan' => $this->product->id_persediaan,
                    'jumlah_barang' => 1,
                    'harga_satuan' => 1,
                ]],
            ]);

        $payment = XenditPayment::query()->firstOrFail();
        $response->assertRedirect(route('employee.penjualan.payment.show', $payment));
        $this->assertTrue($payment->isSimulation());
        $this->assertSame('75000.00', $payment->amount);
        $this->assertSame(5.0, (float) $this->product->fresh()->stok);
        $this->assertDatabaseCount('penjualan', 0);

        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.penjualan.payment.show', $payment))
            ->assertOk()
            ->assertSee('QR ini tidak dapat digunakan untuk membayar sungguhan')
            ->assertSee('Bayar')
            ->assertDontSee('Bayar (Simulasi)');

        $this->actingAs($this->employee, 'employee')
            ->post(route('employee.penjualan.payment.simulate', $payment))
            ->assertRedirect();

        $payment->refresh();
        $this->assertSame('SUCCEEDED', $payment->status);
        $this->assertNotNull($payment->id_penjualan);
        $this->assertSame(4.0, (float) $this->product->fresh()->stok);
        $this->assertDatabaseCount('penjualan', 1);
        $this->assertDatabaseHas('detail_penjualan', [
            'id_penjualan' => $payment->id_penjualan,
            'id_persediaan' => $this->product->id_persediaan,
            'harga_satuan' => 75000,
            'jumlah_barang' => 1,
        ]);
        $this->assertDatabaseHas('penjualan', [
            'id_penjualan' => $payment->id_penjualan,
            'metode_pembayaran' => 'qris',
            'status_pembayaran' => 'TERBAYAR',
        ]);
        Http::assertNothingSent();
    }

    public function test_cashier_can_complete_cash_payment_without_creating_qris_payment(): void
    {
        Http::fake();

        $response = $this->actingAs($this->employee, 'employee')
            ->post(route('employee.penjualan.cashier.store'), [
                'metode_pembayaran' => 'store_cash',
                'dikirim' => 'ya',
                'pelanggan_baru' => [
                    'nama_pelanggan' => 'Pelanggan Cash',
                    'no_hp' => '08123456789',
                    'alamat' => 'Jl. Tunai No. 5',
                ],
                'tanggal' => today()->toDateString(),
                'items' => [[
                    'id_persediaan' => $this->product->id_persediaan,
                    'jumlah_barang' => 2,
                    'harga_satuan' => 1,
                ]],
            ]);

        $sale = Penjualan::query()->firstOrFail();
        $response->assertRedirect(route('employee.penjualan.show', $sale));
        $this->assertSame('store_cash', $sale->metode_pembayaran);
        $this->assertSame('TERBAYAR', $sale->status_pembayaran);
        $this->assertDatabaseHas('penjualan', [
            'id_penjualan' => $sale->id_penjualan,
            'alamat_pengiriman' => 'Jl. Tunai No. 5',
            'telepon_penerima' => '08123456789',
        ]);
        $this->assertDatabaseHas('detail_penjualan', [
            'id_penjualan' => $sale->id_penjualan,
            'id_persediaan' => $this->product->id_persediaan,
            'harga_satuan' => 75000,
            'jumlah_barang' => 2,
        ]);
        $this->assertDatabaseHas('persediaan', [
            'id_persediaan' => $this->product->id_persediaan,
            'stok' => 3,
        ]);
        $this->assertDatabaseCount('xendit_payments', 0);
        Http::assertNothingSent();
    }

    public function test_sale_requires_customer_details(): void
    {
        $response = $this->actingAs($this->employee, 'employee')
            ->post(route('employee.penjualan.cashier.store'), [
                'metode_pembayaran' => 'qris',
                'tanggal' => today()->toDateString(),
                'items' => [[
                    'id_persediaan' => $this->product->id_persediaan,
                    'jumlah_barang' => 1,
                    'harga_satuan' => 75000,
                ]],
            ]);

        $response->assertSessionHasErrors('id_pelanggan');
        $this->assertDatabaseCount('penjualan', 0);
    }

    public function test_new_cashier_customer_requires_a_shipping_address(): void
    {
        $response = $this->actingAs($this->employee, 'employee')
            ->post(route('employee.penjualan.cashier.store'), [
                'metode_pembayaran' => 'qris',
                'dikirim' => 'ya',
                'pelanggan_baru' => [
                    'nama_pelanggan' => 'Pelanggan Tanpa Alamat',
                ],
                'tanggal' => today()->toDateString(),
                'items' => [[
                    'id_persediaan' => $this->product->id_persediaan,
                    'jumlah_barang' => 1,
                    'harga_satuan' => 75000,
                ]],
            ]);

        $response->assertSessionHasErrors('pelanggan_baru.alamat');
        $this->assertDatabaseCount('pelanggan', 1);
        $this->assertDatabaseCount('penjualan', 0);
    }

    public function test_cashier_can_checkout_without_shipping_address_when_not_delivering(): void
    {
        $this->fakeXenditPayment();

        $response = $this->actingAs($this->employee, 'employee')
            ->post(route('employee.penjualan.cashier.store'), [
                'metode_pembayaran' => 'qris',
                'dikirim' => 'tidak',
                'pelanggan_baru' => [
                    'nama_pelanggan' => 'Pelanggan Ambil Sendiri',
                ],
                'tanggal' => today()->toDateString(),
                'items' => [[
                    'id_persediaan' => $this->product->id_persediaan,
                    'jumlah_barang' => 1,
                    'harga_satuan' => 75000,
                ]],
            ]);

        $customer = Pelanggan::query()->where('nama_pelanggan', 'Pelanggan Ambil Sendiri')->firstOrFail();
        $payment = XenditPayment::query()->firstOrFail();
        $response->assertRedirect(route('employee.penjualan.payment.show', $payment));
        $this->assertNull($customer->alamat);
        $this->assertFalse($payment->dikirim);

        app(\App\Services\PenjualanPaymentSettlementService::class)->capture($payment, 'py_nondelivery');
        $sale = Penjualan::query()->firstOrFail();
        $this->assertFalse($sale->dikirim);

        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.pengiriman.index'))
            ->assertOk()
            ->assertDontSee('Pelanggan Ambil Sendiri');
    }

    public function test_sale_rejects_more_than_three_decimal_places(): void
    {
        $response = $this->actingAs($this->employee, 'employee')
            ->post(route('employee.penjualan.store'), [
                'id_pelanggan' => $this->customer->id_pelanggan,
                'tanggal' => today()->toDateString(),
                'items' => [[
                    'id_persediaan' => $this->product->id_persediaan,
                    'jumlah_barang' => '0.0001',
                    'harga_satuan' => 75000,
                ]],
            ]);

        $response->assertSessionHasErrors('items.0.jumlah_barang');
        $this->assertDatabaseCount('penjualan', 0);
        $this->assertDatabaseHas('persediaan', [
            'id_persediaan' => $this->product->id_persediaan,
            'stok' => 5,
        ]);
    }

    public function test_employee_can_download_customer_shipping_pdf_with_a_sale(): void
    {
        $penjualan = Penjualan::query()->create([
            'id_penjualan' => 'PJL260001',
            'id_pelanggan' => $this->customer->id_pelanggan,
            'id_pegawai' => $this->employee->id_pegawai,
            'tanggal' => today()->toDateString(),
        ]);
        \App\Models\DetailPenjualan::query()->create([
            'id_penjualan' => $penjualan->id_penjualan,
            'id_persediaan' => $this->product->id_persediaan,
            'satuan' => $this->product->satuan,
            'harga_satuan' => 75000,
            'jumlah_barang' => 2,
        ]);

        $response = $this->actingAs($this->employee, 'employee')
            ->get(route('employee.pelanggan.pdf', $this->customer));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', $response->headers->get('content-type'));
    }

    public function test_employee_can_edit_shipment_details_without_changing_sale_items_or_stock(): void
    {
        $this->actingAs($this->employee, 'employee')
            ->post(route('employee.penjualan.store'), [
                'id_pelanggan' => $this->customer->id_pelanggan,
                'tanggal' => today()->toDateString(),
                'items' => [[
                    'id_persediaan' => $this->product->id_persediaan,
                    'jumlah_barang' => 2,
                    'harga_satuan' => 75000,
                ]],
            ])
            ->assertRedirect();

        $transaction = Penjualan::query()->firstOrFail();

        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.pengiriman.edit', $transaction))
            ->assertOk()
            ->assertSee('Ubah pengiriman')
            ->assertSee($this->customer->nama_pelanggan)
            ->assertDontSee('name="id_pelanggan"', false)
            ->assertSee('Alamat')
            ->assertSee('Nomor handphone')
            ->assertDontSee('Rincian barang')
            ->assertSee($transaction->id_pengiriman);

        $otherCustomer = Pelanggan::query()->create([
            'id_pelanggan' => 'PLG0002',
            'nama_pelanggan' => 'Pelanggan Lain',
        ]);

        $this->actingAs($this->employee, 'employee')
            ->put(route('employee.pengiriman.update', $transaction), [
                'id_pelanggan' => $otherCustomer->id_pelanggan,
                'tanggal' => today()->toDateString(),
                'alamat_pengiriman' => 'Jl. Mawar No. 10',
                'telepon_penerima' => '081234567890',
            ])
            ->assertRedirect(route('employee.pengiriman.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('detail_penjualan', [
            'id_penjualan' => $transaction->id_penjualan,
            'jumlah_barang' => 2,
            'harga_satuan' => 75000,
        ]);
        $this->assertDatabaseHas('persediaan', [
            'id_persediaan' => $this->product->id_persediaan,
            'stok' => 3,
        ]);
        $this->assertDatabaseHas('penjualan', [
            'id_penjualan' => $transaction->id_penjualan,
            'id_pengiriman' => $transaction->id_pengiriman,
            'id_pelanggan' => $this->customer->id_pelanggan,
            'alamat_pengiriman' => 'Jl. Mawar No. 10',
            'telepon_penerima' => '081234567890',
        ]);
    }

    public function test_shipment_edit_requires_valid_contact_details(): void
    {
        $this->actingAs($this->employee, 'employee')
            ->post(route('employee.penjualan.store'), [
                'id_pelanggan' => $this->customer->id_pelanggan,
                'tanggal' => today()->toDateString(),
                'items' => [[
                    'id_persediaan' => $this->product->id_persediaan,
                    'jumlah_barang' => 2,
                    'harga_satuan' => 75000,
                ]],
            ])
            ->assertRedirect();

        $transaction = Penjualan::query()->firstOrFail();

        $this->actingAs($this->employee, 'employee')
            ->put(route('employee.pengiriman.update', $transaction), [
                'tanggal' => today()->toDateString(),
                'alamat_pengiriman' => '',
                'telepon_penerima' => '',
            ])
            ->assertSessionHasErrors(['alamat_pengiriman', 'telepon_penerima']);

        $this->assertDatabaseHas('detail_penjualan', [
            'id_penjualan' => $transaction->id_penjualan,
            'jumlah_barang' => 2,
            'harga_satuan' => 75000,
        ]);
        $this->assertDatabaseHas('persediaan', [
            'id_persediaan' => $this->product->id_persediaan,
            'stok' => 3,
        ]);
    }

    public function test_employee_can_delete_shipment_and_restore_stock(): void
    {
        $this->actingAs($this->employee, 'employee')
            ->post(route('employee.penjualan.store'), [
                'id_pelanggan' => $this->customer->id_pelanggan,
                'tanggal' => today()->toDateString(),
                'items' => [[
                    'id_persediaan' => $this->product->id_persediaan,
                    'jumlah_barang' => 2,
                    'harga_satuan' => 75000,
                ]],
            ])
            ->assertRedirect();

        $transaction = Penjualan::query()->firstOrFail();

        $this->actingAs($this->employee, 'employee')
            ->delete(route('employee.pengiriman.destroy', $transaction))
            ->assertRedirect(route('employee.pengiriman.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('penjualan', [
            'id_penjualan' => $transaction->id_penjualan,
        ]);
        $this->assertDatabaseMissing('detail_penjualan', [
            'id_penjualan' => $transaction->id_penjualan,
        ]);
        $this->assertDatabaseHas('persediaan', [
            'id_persediaan' => $this->product->id_persediaan,
            'stok' => 5,
        ]);
    }

    public function test_employee_can_download_customer_shipping_pdf_without_sales(): void
    {
        $response = $this->actingAs($this->employee, 'employee')
            ->get(route('employee.pelanggan.pdf', $this->customer));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', $response->headers->get('content-type'));
    }

    public function test_cashier_shows_inventory_selling_price(): void
    {
        $sale = Penjualan::query()->create([
            'id_penjualan' => 'PJL0001',
            'id_pelanggan' => $this->customer->id_pelanggan,
            'id_pegawai' => $this->employee->id_pegawai,
            'tanggal' => today()->toDateString(),
        ]);
        $sale->detailPenjualan()->create([
            'id_persediaan' => $this->product->id_persediaan,
            'harga_satuan' => 60000,
            'jumlah_barang' => 1,
        ]);

        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.penjualan.index'))
            ->assertOk()
            ->assertSee('Kasir')
            ->assertSee('Semen')
            ->assertSee('Stok: 5 sak')
            ->assertSee('Rp75.000')
            ->assertDontSee('Rp60.000')
            ->assertSee('Keranjang')
            ->assertDontSee('Pilih pelanggan')
            ->assertSee('Metode pembayaran')
            ->assertSee('value="qris"', false)
            ->assertSee('value="store_cash"', false)
            ->assertSee('Cash')
            ->assertSee('Nama pelanggan')
            ->assertSee('Dikirim atau tidak')
            ->assertSee('Alamat pengiriman')
            ->assertSee('css/cashier.css');
    }

    public function test_cashier_uses_inventory_price_instead_of_submitted_price(): void
    {
        $this->fakeXenditPayment();

        $response = $this->actingAs($this->employee, 'employee')
            ->post(route('employee.penjualan.cashier.store'), [
                'metode_pembayaran' => 'qris',
                'dikirim' => 'ya',
                'pelanggan_baru' => [
                    'nama_pelanggan' => 'Pelanggan Kasir',
                    'alamat' => 'Jl. Contoh No. 10',
                ],
                'tanggal' => today()->toDateString(),
                'items' => [[
                    'id_persediaan' => $this->product->id_persediaan,
                    'jumlah_barang' => 1,
                    'harga_satuan' => 100,
                ]],
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('xendit_payments', [
            'amount' => 75000,
            'status' => 'PENDING',
        ]);
        Http::assertSent(fn ($request) => (float) $request['request_amount'] === 75000.0
            && $request['currency'] === 'IDR'
            && $request['channel_code'] === 'QRIS'
            && $request['channel_properties']['qr_string_type'] === 'DYNAMIC'
            && $request->hasHeader('api-version', '2024-11-11'));
        $this->assertDatabaseCount('detail_penjualan', 0);
    }

    public function test_cashier_rejects_a_xendit_public_key_without_sending_a_payment_request(): void
    {
        $this->fakeXenditPayment();
        config(['services.xendit.secret_key' => 'xnd_public_test_key']);

        $this->actingAs($this->employee, 'employee')
            ->post(route('employee.penjualan.cashier.store'), [
                'metode_pembayaran' => 'qris',
                'dikirim' => 'ya',
                'pelanggan_baru' => [
                    'nama_pelanggan' => 'Pelanggan Kasir',
                    'alamat' => 'Jl. Contoh No. 10',
                ],
                'tanggal' => today()->toDateString(),
                'items' => [[
                    'id_persediaan' => $this->product->id_persediaan,
                    'jumlah_barang' => 1,
                    'harga_satuan' => 75000,
                ]],
            ])
            ->assertSessionHasErrors([
                'payment' => 'XENDIT_SECRET_KEY berisi Public Key. Ganti dengan Secret Key Xendit dari dashboard.',
            ]);

        Http::assertNothingSent();
        $this->assertDatabaseCount('xendit_payments', 0);
        $this->assertDatabaseHas('persediaan', [
            'id_persediaan' => $this->product->id_persediaan,
            'stok' => 5,
        ]);
    }

    public function test_xendit_validation_details_are_shown_without_reserving_stock(): void
    {
        config([
            'services.xendit.simulation' => false,
            'services.xendit.secret_key' => 'xnd_development_test_key',
            'services.xendit.webhook_token' => 'test-webhook-token',
        ]);
        Http::fake([
            'https://api.xendit.co/v3/payment_requests' => Http::response([
                'error_code' => 'API_VALIDATION_ERROR',
                'message' => 'Invalid request.',
                'errors' => [[
                    'path' => 'channel_code',
                    'message' => 'Channel is not enabled.',
                ]],
            ], 400),
        ]);

        $this->actingAs($this->employee, 'employee')
            ->post(route('employee.penjualan.cashier.store'), [
                'metode_pembayaran' => 'qris',
                'dikirim' => 'ya',
                'pelanggan_baru' => [
                    'nama_pelanggan' => 'Pelanggan Kasir',
                    'alamat' => 'Jl. Contoh No. 10',
                ],
                'tanggal' => today()->toDateString(),
                'items' => [[
                    'id_persediaan' => $this->product->id_persediaan,
                    'jumlah_barang' => 1,
                    'harga_satuan' => 75000,
                ]],
            ])
            ->assertSessionHasErrors([
                'payment' => 'Xendit menolak data pembayaran QRIS (HTTP 400). Kode: API_VALIDATION_ERROR. Detail: Invalid request.; channel_code: Channel is not enabled.',
            ]);

        $this->assertDatabaseCount('xendit_payments', 0);
        $this->assertDatabaseHas('persediaan', [
            'id_persediaan' => $this->product->id_persediaan,
            'stok' => 5,
        ]);
    }

    public function test_expired_qris_payment_releases_reserved_stock_once(): void
    {
        $this->fakeXenditPayment();

        $this->actingAs($this->employee, 'employee')
            ->post(route('employee.penjualan.cashier.store'), [
                'metode_pembayaran' => 'qris',
                'dikirim' => 'ya',
                'pelanggan_baru' => [
                    'nama_pelanggan' => 'Pelanggan Kasir',
                    'alamat' => 'Jl. Contoh No. 10',
                ],
                'tanggal' => today()->toDateString(),
                'items' => [[
                    'id_persediaan' => $this->product->id_persediaan,
                    'jumlah_barang' => 2,
                    'harga_satuan' => 75000,
                ]],
            ])->assertRedirect();

        $payment = XenditPayment::query()->firstOrFail();
        $this->postJson(route('xendit.webhook'), [
            'event' => 'payment_request.expiry',
            'data' => ['payment_request_id' => $payment->payment_request_id],
        ], ['x-callback-token' => 'test-webhook-token'])->assertOk();
        $this->assertDatabaseHas('persediaan', [
            'id_persediaan' => $this->product->id_persediaan,
            'stok' => 5,
        ]);

        $this->postJson(route('xendit.webhook'), [
            'event' => 'payment_request.expiry',
            'data' => ['payment_request_id' => $payment->payment_request_id],
        ], ['x-callback-token' => 'test-webhook-token'])->assertOk();
        $this->assertDatabaseHas('persediaan', [
            'id_persediaan' => $this->product->id_persediaan,
            'stok' => 5,
        ]);
        $this->assertDatabaseHas('xendit_payments', [
            'id' => $payment->id,
            'status' => 'EXPIRED',
        ]);

        $this->product->update(['stok' => 0]);
        $this->postJson(route('xendit.webhook'), [
            'event' => 'payment.capture',
            'data' => [
                'payment_request_id' => $payment->payment_request_id,
                'payment_id' => 'py_late_capture',
                'reference_id' => $payment->reference_id,
                'request_amount' => 150000,
                'currency' => 'IDR',
                'status' => 'SUCCEEDED',
            ],
        ], ['x-callback-token' => 'test-webhook-token'])->assertOk();
        $this->assertDatabaseHas('xendit_payments', [
            'id' => $payment->id,
            'status' => 'PAID_STOCK_CONFLICT',
            'payment_id' => 'py_late_capture',
        ]);
        $this->assertDatabaseCount('penjualan', 0);
    }

    public function test_customer_checkout_uploads_private_transfer_proof_and_verifies_without_second_stock_change(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        session(['customer_cart' => [$this->product->id_persediaan => 2]]);
        $this->get(route('customer.checkout'))
            ->assertOk()
            ->assertSee('Transfer bank manual')
            ->assertSee('data-validation-error="nama_pelanggan"', false);

        $response = $this->post(route('customer.checkout.store'), [
            'nama_pelanggan' => 'Pembeli Online',
            'no_hp' => '081234567890',
            'jenis_pengiriman' => 'pengiriman',
            'alamat' => 'Jl. Contoh No. 12',
            'latitude' => '-6.2000000',
            'longitude' => '106.8166667',
            'metode_pembayaran' => 'bank_transfer',
        ]);

        $sale = Penjualan::query()->firstOrFail();
        $payment = \App\Models\CustomerPayment::query()->firstOrFail();
        $response->assertRedirect(route('customer.orders.show', $sale));
        $this->assertSame('AWAITING_PAYMENT', $payment->status);
        $this->assertSame('6281234567890', $sale->telepon_penerima);
        $this->assertEquals(-6.2, (float) $sale->latitude_pengiriman);
        $this->get(route('customer.orders.show', $sale))
            ->assertOk()
            ->assertSee($sale->id_penjualan)
            ->assertSee('Transfer bank')
            ->assertSee('data-proof-error', false);
        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.payments.index'))
            ->assertOk()
            ->assertSee('Pemesanan online')
            ->assertSee($sale->id_penjualan)
            ->assertSee('Menunggu pembayaran pelanggan')
            ->assertSee('payment-notification-badge');
        $this->assertDatabaseHas('persediaan', [
            'id_persediaan' => $this->product->id_persediaan,
            'stok' => 3,
        ]);

        $this->post(route('customer.orders.proof', $sale), [])
            ->assertSessionHasErrors(['bukti_pembayaran' => 'Wajib diisi!']);
        $this->post(route('customer.orders.proof', $sale), [
            'bukti_pembayaran' => UploadedFile::fake()->create('oversize.pdf', 8193, 'application/pdf'),
        ])->assertSessionHasErrors(['bukti_pembayaran' => 'Format file tidak didukung']);

        $this->post(route('customer.orders.proof', $sale), [
            'bukti_pembayaran' => UploadedFile::fake()->createWithContent(
                'transfer.pdf',
                '%PDF-1.4 sample transfer receipt'
            ),
        ])->assertRedirect();

        $payment->refresh();
        $this->assertSame('AWAITING_VERIFICATION', $payment->status);
        \Illuminate\Support\Facades\Storage::disk('local')->assertExists($payment->proof_path);

        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.payments.index'))
            ->assertOk()
            ->assertSee('Pemesanan online')
            ->assertSee('Verifikasi');
        $this->actingAs($this->employee, 'employee')
            ->post(route('employee.payments.update', $payment), ['action' => 'approve'])
            ->assertRedirect();
        $this->assertDatabaseHas('penjualan', [
            'id_penjualan' => $sale->id_penjualan,
            'status_pengiriman' => 'DISIAPKAN',
            'status_pembayaran' => 'TERBAYAR',
        ]);
        $this->post(route('customer.orders.received', $sale))
            ->assertSessionHasErrors('order');
        $this->get(route('customer.orders.index'))
            ->assertOk()
            ->assertSee('Pesanan hanya dapat dikonfirmasi setelah pesanan berstatus dalam pengiriman');
        $this->actingAs($this->employee, 'employee')
            ->post(route('employee.pengiriman.print', $sale))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.payments.index'))
            ->assertOk()
            ->assertSee($sale->id_penjualan)
            ->assertSee('Lunas')
            ->assertDontSee('payment-notification-badge');

        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.penjualan.history'))
            ->assertOk()
            ->assertSee($sale->id_penjualan)
            ->assertSee('OrderGudangIn')
            ->assertSee('Dalam pengiriman');

        $this->assertDatabaseHas('customer_payments', [
            'id' => $payment->id,
            'status' => 'PAID',
            'verified_by_type' => 'employee',
        ]);
        $this->assertDatabaseHas('penjualan', [
            'id_penjualan' => $sale->id_penjualan,
            'status_pembayaran' => 'TERBAYAR',
        ]);
        $this->assertDatabaseHas('penjualan', [
            'id_penjualan' => $sale->id_penjualan,
            'status_pengiriman' => 'DALAM_PENGIRIMAN',
        ]);
        $this->assertNotNull($sale->fresh()->surat_jalan_dicetak_at);
        $this->assertDatabaseHas('persediaan', [
            'id_persediaan' => $this->product->id_persediaan,
            'stok' => 3,
        ]);
        $this->get(route('customer.orders.show', $sale))
            ->assertOk()
            ->assertSee('Dalam pengiriman');
        $this->get(route('customer.orders.index'))
            ->assertOk()
            ->assertSee('Dikirim')
            ->assertSee('Pesanan diterima');
        \Illuminate\Support\Facades\DB::table('penjualan')
            ->where('id_penjualan', $sale->id_penjualan)
            ->update(['surat_jalan_dicetak_at' => null]);
        $this->post(route('customer.orders.received', $sale))
            ->assertRedirect(route('customer.orders.index', ['received' => 1]));
        $this->assertDatabaseHas('penjualan', [
            'id_penjualan' => $sale->id_penjualan,
            'status_pengiriman' => 'SELESAI',
        ]);
        $this->assertDatabaseHas('order_events', [
            'id_penjualan' => $sale->id_penjualan,
            'event_type' => 'DELIVERY_STATUS',
            'status' => 'SELESAI',
            'actor_type' => 'customer',
        ]);
        $this->get(route('customer.orders.index', ['received' => 1]))
            ->assertOk()
            ->assertSee('Terima kasih, pesanan telah dikonfirmasi diterima.');
    }

    public function test_checkout_validation_returns_field_specific_errors_and_preserves_input(): void
    {
        session(['customer_cart' => [$this->product->id_persediaan => 1]]);

        $this->post(route('customer.checkout.store'), [
            'nama_pelanggan' => 'A',
            'no_hp' => '6281234567890',
            'jenis_pengiriman' => 'pengiriman',
            'alamat' => 'Jln',
            'metode_pembayaran' => '',
        ])
            ->assertSessionHasErrors([
                'nama_pelanggan' => 'Nama penerima tidak valid',
                'no_hp' => 'Nomor WhatsApp tidak valid',
                'alamat' => 'Alamat tidak valid',
                'metode_pembayaran' => 'Wajib diisi!',
            ])
            ->assertSessionHas('_old_input.nama_pelanggan', 'A');

        $this->post(route('customer.checkout.store'), [
            'nama_pelanggan' => '',
            'no_hp' => '',
            'jenis_pengiriman' => 'pengiriman',
            'alamat' => '',
            'metode_pembayaran' => '',
        ])->assertSessionHasErrors([
            'nama_pelanggan' => 'Wajib diisi!',
            'no_hp' => 'Wajib diisi!',
            'alamat' => 'Wajib diisi!',
            'metode_pembayaran' => 'Wajib diisi!',
        ]);
    }

    public function test_checkout_rejects_cart_quantities_that_exceed_current_stock(): void
    {
        session(['customer_cart' => [$this->product->id_persediaan => 6]]);

        $this->post(route('customer.checkout.store'), [
            'nama_pelanggan' => 'Pembeli Online',
            'no_hp' => '081234567890',
            'jenis_pengiriman' => 'ambil_di_toko',
            'metode_pembayaran' => 'bank_transfer',
        ])->assertSessionHasErrors(['cart' => 'Stok tidak mencukupi']);

        $this->assertDatabaseCount('penjualan', 0);
    }

    public function test_customer_qris_checkout_is_settled_from_xendit_webhook(): void
    {
        $this->fakeXenditPayment();
        session(['customer_cart' => [$this->product->id_persediaan => 2]]);

        $response = $this->post(route('customer.checkout.store'), [
            'nama_pelanggan' => 'Pembeli Online',
            'no_hp' => '081234567890',
            'jenis_pengiriman' => 'pengiriman',
            'alamat' => 'Jl. Contoh No. 12',
            'metode_pembayaran' => 'qris',
        ]);

        $sale = Penjualan::query()->firstOrFail();
        $customerPayment = \App\Models\CustomerPayment::query()->firstOrFail();
        $xenditPayment = XenditPayment::query()->firstOrFail();
        $response->assertRedirect(route('customer.orders.show', $sale));
        $this->assertSame('xendit', $customerPayment->provider);
        $this->assertSame($sale->id_penjualan, $xenditPayment->id_penjualan);
        $this->assertSame('pr_test_1', $xenditPayment->payment_request_id);
        $this->assertDatabaseHas('persediaan', [
            'id_persediaan' => $this->product->id_persediaan,
            'stok' => 3,
        ]);
        $this->get(route('customer.orders.show', $sale))
            ->assertOk()
            ->assertSee('Bayar dengan QRIS')
            ->assertSee('class="back-button"');

        $xenditPayment->update(['payment_request_id' => 'pending-'.$xenditPayment->reference_id]);
        $this->postJson(route('xendit.webhook'), [
            'event' => 'payment.capture',
            'data' => [
                'payment_request_id' => 'pr_recovered_1',
                'payment_id' => 'py_customer_1',
                'reference_id' => $xenditPayment->reference_id,
                'request_amount' => 150000,
                'currency' => 'IDR',
                'status' => 'SUCCEEDED',
            ],
        ], ['x-callback-token' => 'test-webhook-token'])->assertOk();

        $this->assertDatabaseHas('customer_payments', [
            'id' => $customerPayment->id,
            'status' => 'PAID',
            'provider_transaction_id' => 'py_customer_1',
        ]);
        $this->assertDatabaseHas('xendit_payments', [
            'id' => $xenditPayment->id,
            'payment_request_id' => 'pr_recovered_1',
            'status' => 'SUCCEEDED',
        ]);
        $this->assertDatabaseHas('penjualan', [
            'id_penjualan' => $sale->id_penjualan,
            'status_pembayaran' => 'TERBAYAR',
            'status_pengiriman' => 'DIPROSES',
        ]);
        $this->get(route('customer.orders.show', $sale))
            ->assertOk()
            ->assertSee('Pembayaran QRIS sudah dikonfirmasi otomatis.')
            ->assertSee('Pesanan masih diproses oleh toko; status pengiriman akan berubah setelah pesanan disiapkan.');
        $this->assertDatabaseHas('persediaan', [
            'id_persediaan' => $this->product->id_persediaan,
            'stok' => 3,
        ]);
        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.payments.index'))
            ->assertOk()
            ->assertSee($sale->id_penjualan)
            ->assertSee('Lunas')
            ->assertSee('Pembayaran QRIS sudah dikonfirmasi otomatis')
            ->assertSee('Verifikasi')
            ->assertSee('payment-notification-badge');
        $this->actingAs($this->employee, 'employee')
            ->post(route('employee.payments.update', $customerPayment), ['action' => 'approve'])
            ->assertRedirect();
        $this->assertDatabaseHas('penjualan', [
            'id_penjualan' => $sale->id_penjualan,
            'status_pengiriman' => 'DISIAPKAN',
        ]);
        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.penjualan.history'))
            ->assertOk()
            ->assertSee($sale->id_penjualan)
            ->assertSee('OrderGudangIn');
        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.payments.index'))
            ->assertOk()
            ->assertDontSee('payment-notification-badge');
    }

    public function test_midtrans_webhook_is_signature_checked_and_idempotent_for_customer_orders(): void
    {
        config([
            'services.midtrans.server_key' => 'midtrans-test-secret',
            'services.midtrans.is_production' => false,
        ]);
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token',
            ]),
        ]);
        session(['customer_cart' => [$this->product->id_persediaan => 2]]);

        $response = $this->post(route('customer.checkout.store'), [
            'nama_pelanggan' => 'Pembeli Online',
            'no_hp' => '081234567890',
            'jenis_pengiriman' => 'ambil_di_toko',
            'metode_pembayaran' => 'qris',
        ]);

        $sale = Penjualan::query()->firstOrFail();
        $payment = \App\Models\CustomerPayment::query()->firstOrFail();
        $response->assertRedirect(route('customer.orders.show', $sale));
        $this->assertSame('https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token', $payment->checkout_url);
        $this->assertDatabaseHas('persediaan', [
            'id_persediaan' => $this->product->id_persediaan,
            'stok' => 3,
        ]);
        $this->actingAs($this->employee, 'employee')
            ->post(route('employee.payments.update', $payment), ['action' => 'approve'])
            ->assertSessionHasErrors('payment');
        $this->assertDatabaseHas('customer_payments', [
            'id' => $payment->id,
            'status' => 'PENDING',
        ]);

        $payload = [
            'order_id' => $payment->provider_order_id,
            'status_code' => '200',
            'gross_amount' => (string) $payment->amount,
            'transaction_status' => 'settlement',
            'transaction_id' => 'midtrans-tx-1',
        ];
        $payload['signature_key'] = hash(
            'sha512',
            $payload['order_id'].$payload['status_code'].$payload['gross_amount'].'midtrans-test-secret'
        );

        $this->postJson(route('midtrans.notification'), array_merge($payload, [
            'signature_key' => 'invalid',
        ]))->assertUnauthorized();
        $this->assertDatabaseHas('customer_payments', [
            'id' => $payment->id,
            'status' => 'PENDING',
        ]);

        $this->postJson(route('midtrans.notification'), $payload)->assertOk();
        $this->postJson(route('midtrans.notification'), $payload)->assertOk();
        $this->assertDatabaseHas('customer_payments', [
            'id' => $payment->id,
            'status' => 'PAID',
            'provider_transaction_id' => 'midtrans-tx-1',
        ]);
        $this->assertDatabaseHas('persediaan', [
            'id_persediaan' => $this->product->id_persediaan,
            'stok' => 3,
        ]);
        $this->assertSame(1, $payment->events()->where('status', 'PAID')->count());
    }

    public function test_failed_midtrans_checkout_restores_reserved_stock_only_once(): void
    {
        config([
            'services.midtrans.server_key' => 'midtrans-test-secret',
            'services.midtrans.is_production' => false,
        ]);
        Http::fake([
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'message' => 'Invalid transaction',
            ], 500),
        ]);
        session(['customer_cart' => [$this->product->id_persediaan => 2]]);

        $this->post(route('customer.checkout.store'), [
            'nama_pelanggan' => 'Pembeli Online',
            'no_hp' => '081234567890',
            'jenis_pengiriman' => 'ambil_di_toko',
            'metode_pembayaran' => 'transfer_gateway',
        ])->assertSessionHasErrors('payment');

        $payment = \App\Models\CustomerPayment::query()->firstOrFail();
        $this->assertDatabaseHas('customer_payments', [
            'id' => $payment->id,
            'status' => 'FAILED',
        ]);
        $this->assertDatabaseHas('persediaan', [
            'id_persediaan' => $this->product->id_persediaan,
            'stok' => 5,
        ]);

        $payload = [
            'order_id' => $payment->provider_order_id,
            'status_code' => '202',
            'gross_amount' => (string) $payment->amount,
            'transaction_status' => 'expire',
        ];
        $payload['signature_key'] = hash(
            'sha512',
            $payload['order_id'].$payload['status_code'].$payload['gross_amount'].'midtrans-test-secret'
        );
        $this->postJson(route('midtrans.notification'), $payload)->assertOk();

        $this->assertDatabaseHas('customer_payments', [
            'id' => $payment->id,
            'status' => 'FAILED',
        ]);
        $this->assertDatabaseHas('persediaan', [
            'id_persediaan' => $this->product->id_persediaan,
            'stok' => 5,
        ]);
    }

    public function test_customer_can_track_by_order_code_and_phone_and_courier_location_is_private(): void
    {
        $this->employee->update(['jabatan' => 'Kurir']);
        session(['customer_cart' => [$this->product->id_persediaan => 1]]);

        $this->post(route('customer.checkout.store'), [
            'nama_pelanggan' => 'Pembeli Online',
            'no_hp' => '081234567890',
            'jenis_pengiriman' => 'pengiriman',
            'alamat' => 'Jl. Contoh No. 12',
            'latitude' => '-6.2',
            'longitude' => '106.8',
            'metode_pembayaran' => 'cod',
        ])->assertRedirect();
        $sale = Penjualan::query()->firstOrFail();
        $payment = \App\Models\CustomerPayment::query()->firstOrFail();
        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.courier.index'))
            ->assertOk()
            ->assertDontSee($sale->id_penjualan);
        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.pengiriman.index'))
            ->assertOk()
            ->assertDontSee($sale->id_penjualan);
        $this->actingAs($this->employee, 'employee')
            ->post(route('employee.pengiriman.print', $sale))
            ->assertSessionHasErrors('order');

        $this->post(route('customer.tracking.lookup'), [
            'kode_pesanan' => $sale->id_penjualan,
            'no_hp' => '081234567891',
        ])->assertSessionHasErrors('kode_pesanan');
        $this->post(route('customer.tracking.lookup'), [
            'kode_pesanan' => $sale->id_pengiriman,
            'no_hp' => '+62 812 3456 7890',
        ])->assertRedirect(route('customer.orders.show', $sale));

        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.payments.index'))
            ->assertOk()
            ->assertSee($sale->id_penjualan)
            ->assertSee('Verifikasi');
        $this->actingAs($this->employee, 'employee')
            ->post(route('employee.payments.update', $payment), ['action' => 'approve'])
            ->assertRedirect();
        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.pengiriman.index'))
            ->assertOk()
            ->assertSee($sale->id_penjualan);
        $this->actingAs($this->employee, 'employee')
            ->post(route('employee.pengiriman.print', $sale))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->actingAs($this->employee, 'employee')
            ->post(route('employee.courier.claim', $sale))
            ->assertRedirect();
        $this->actingAs($this->employee, 'employee')
            ->postJson(route('employee.courier.location', $sale), [
                'latitude' => '-6.2012345',
                'longitude' => '106.8123456',
            ])->assertOk();

        $this->getJson(route('customer.orders.courier-location', $sale))
            ->assertOk()
            ->assertJsonPath('status', 'DALAM_PENGIRIMAN')
            ->assertJsonPath('location.latitude', -6.2012345);
        $this->assertDatabaseHas('courier_locations', [
            'id_penjualan' => $sale->id_penjualan,
            'id_kurir' => $this->employee->id_pegawai,
        ]);

        $this->actingAs($this->employee, 'employee')
            ->patch(route('employee.courier.status', $sale), ['status_pengiriman' => 'SELESAI'])
            ->assertSessionHasErrors('status_pengiriman');
        $this->post(route('customer.orders.received', $sale))
            ->assertRedirect(route('customer.orders.index', ['received' => 1]));
        $this->assertDatabaseHas('customer_payments', [
            'id' => $payment->id,
            'status' => 'PENDING',
        ]);
        $this->assertDatabaseHas('penjualan', [
            'id_penjualan' => $sale->id_penjualan,
            'status_pengiriman' => 'SELESAI',
        ]);
        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.payments.index'))
            ->assertOk()
            ->assertSee($sale->id_penjualan)
            ->assertSee('payment-notification-badge')
            ->assertSee('Verifikasi pembayaran COD setelah pesanan diterima');
        $this->actingAs($this->employee, 'employee')
            ->post(route('employee.payments.update', $payment), ['action' => 'approve'])
            ->assertRedirect();
        $this->assertDatabaseHas('customer_payments', [
            'id' => $payment->id,
            'status' => 'PAID',
        ]);
        $this->assertDatabaseHas('penjualan', [
            'id_penjualan' => $sale->id_penjualan,
            'status_pembayaran' => 'TERBAYAR',
        ]);
        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.payments.index'))
            ->assertOk()
            ->assertDontSee('payment-notification-badge');
    }

    private function fakeXenditPayment(): void
    {
        config([
            'services.xendit.simulation' => false,
            'services.xendit.secret_key' => 'xnd_development_key',
            'services.xendit.webhook_token' => 'test-webhook-token',
        ]);

        Http::fake([
            'https://api.xendit.co/v3/payment_requests' => Http::response([
                'payment_request_id' => 'pr_test_1',
                'actions' => [[
                    'type' => 'PRESENT_TO_CUSTOMER',
                    'value' => 'test-qris-payload',
                    'descriptor' => 'QR_CODE',
                ]],
            ]),
        ]);
    }

    public function test_sale_with_insufficient_stock_is_rolled_back(): void
    {
        $response = $this->actingAs($this->employee, 'employee')
            ->post(route('employee.penjualan.store'), [
                'id_pelanggan' => $this->customer->id_pelanggan,
                'tanggal' => today()->toDateString(),
                'items' => [[
                    'id_persediaan' => $this->product->id_persediaan,
                    'jumlah_barang' => 6,
                    'harga_satuan' => 75000,
                ]],
            ]);

        $response->assertSessionHasErrors('items');
        $this->assertDatabaseCount('penjualan', 0);
        $this->assertDatabaseHas('persediaan', [
            'id_persediaan' => $this->product->id_persediaan,
            'stok' => 5,
        ]);
    }

    public function test_purchase_adds_stock_only_after_receipt_is_confirmed(): void
    {
        $response = $this->actingAs($this->employee, 'employee')
            ->post(route('employee.pembelian.store'), [
                'id_supplier' => $this->supplier->id_supplier,
                'tanggal' => today()->toDateString(),
                'items' => [[
                    'id_persediaan' => $this->product->id_persediaan,
                    'jumlah_barang' => 4,
                    'harga_beli' => 60000,
                ]],
            ]);

        $purchase = Pembelian::query()->firstOrFail();
        $response->assertRedirect(route('employee.pembelian.index'));
        $this->actingAs($this->employee, 'employee')
            ->get(route('employee.penjualan.history'))
            ->assertOk()
            ->assertSee($purchase->id_pembelian)
            ->assertSee('Supplier Uji')
            ->assertSee('Pembelian')
            ->assertSee('Kategori')
            ->assertSee(route('employee.pembelian.show', $purchase), false);
        $this->assertDatabaseHas('persediaan', [
            'id_persediaan' => $this->product->id_persediaan,
            'stok' => 5,
        ]);
        $this->actingAs($this->employee, 'employee')
            ->patch(route('employee.pembelian.status', $purchase), ['status_pengiriman' => 'Diterima'])
            ->assertRedirect(route('employee.pembelian.show', $purchase));

        $this->assertDatabaseHas('persediaan', [
            'id_persediaan' => $this->product->id_persediaan,
            'stok' => 9,
        ]);
        $this->actingAs($this->employee, 'employee')
            ->patch(route('employee.pembelian.status', $purchase), ['status_pengiriman' => 'Diterima'])
            ->assertSessionHasErrors('status_pengiriman');

        $this->assertDatabaseHas('persediaan', [
            'id_persediaan' => $this->product->id_persediaan,
            'stok' => 9,
        ]);
    }

    public function test_received_purchase_adds_fractional_stock_in_item_unit(): void
    {
        $this->product->update(['satuan' => 'meter', 'stok' => 3.25]);

        $response = $this->actingAs($this->employee, 'employee')
            ->post(route('employee.pembelian.store'), [
                'id_supplier' => $this->supplier->id_supplier,
                'tanggal' => today()->toDateString(),
                'status_pengiriman' => 'Diterima',
                'items' => [[
                    'id_persediaan' => $this->product->id_persediaan,
                    'jumlah_barang' => '1.125',
                    'harga_beli' => 60000,
                ]],
            ]);

        $response->assertRedirect(route('employee.pembelian.index'));
        $purchase = Pembelian::query()->firstOrFail();
        $this->assertSame('Diproses', $purchase->status_pengiriman);
        $this->assertDatabaseHas('detail_pembelian', [
            'id_persediaan' => $this->product->id_persediaan,
            'jumlah_barang' => '1.125',
            'satuan' => 'meter',
        ]);
        $this->assertDatabaseHas('persediaan', [
            'id_persediaan' => $this->product->id_persediaan,
            'stok' => '3.250',
            'satuan' => 'meter',
        ]);

        $this->actingAs($this->employee, 'employee')
            ->patch(route('employee.pembelian.status', $purchase), ['status_pengiriman' => 'Diterima'])
            ->assertRedirect(route('employee.pembelian.show', $purchase));

        $this->assertDatabaseHas('persediaan', [
            'id_persediaan' => $this->product->id_persediaan,
            'stok' => '4.375',
            'satuan' => 'meter',
        ]);
    }

    public function test_inventory_unit_cannot_change_after_transactions_exist(): void
    {
        $sale = Penjualan::query()->create([
            'id_penjualan' => 'PJL0001',
            'id_pelanggan' => $this->customer->id_pelanggan,
            'id_pegawai' => $this->employee->id_pegawai,
            'tanggal' => today()->toDateString(),
        ]);
        $sale->detailPenjualan()->create([
            'id_persediaan' => $this->product->id_persediaan,
            'harga_satuan' => 75000,
            'jumlah_barang' => 1,
        ]);

        $this->actingAs($this->employee, 'employee')
            ->put(route('employee.persediaan.update', $this->product), [
                'nama_barang' => 'Semen',
                'kategori_barang' => '',
                'satuan' => 'kg',
                'harga_jual' => 75000,
                'stok' => 5,
                'stok_minimum' => 0,
            ])
            ->assertSessionHasErrors('satuan');

        $this->assertDatabaseHas('persediaan', [
            'id_persediaan' => $this->product->id_persediaan,
            'satuan' => 'sak',
        ]);
    }

    public function test_purchase_ocr_api_returns_json_and_receipt_token(): void
    {
        Storage::fake('local');

        $this->mock(ReceiptOcrService::class, function ($mock): void {
            $mock->shouldReceive('extract')->once()->andReturn('NOTA PEMBELIAN');
        });

        $response = $this->actingAs($this->employee, 'employee')
            ->postJson(route('employee.pembelian.ocr.api'), [
                'receipt' => UploadedFile::fake()->createWithContent(
                    'nota.png',
                    base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=')
                )->mimeType('image/png'),
            ]);

        $response->assertCreated()
            ->assertJson([
                'success' => true,
                'message' => 'Nota berhasil diproses.',
                'data' => [
                    'hasil_ocr' => 'NOTA PEMBELIAN',
                ],
            ])
            ->assertJsonStructure([
                'data' => ['receipt_token', 'hasil_ocr', 'file_path'],
            ]);

        $token = $response->json('data.receipt_token');
        $this->assertTrue(is_string($token) && Str::isUuid($token));
        $this->assertArrayHasKey(
            $token,
            session('receipt_drafts', [])
        );
    }

    public function test_ocr_review_is_saved_with_the_purchase_and_private_receipt(): void
    {
        Storage::fake('local');
        $token = (string) Str::uuid();
        $path = "receipts/{$token}.png";
        Storage::disk('local')->put($path, 'private receipt');

        $response = $this->actingAs($this->employee, 'employee')
            ->withSession([
                'receipt_drafts' => [
                    $token => [
                        'employee_id' => $this->employee->id_pegawai,
                        'file_path' => $path,
                        'hasil_ocr' => 'Teks OCR awal',
                    ],
                ],
            ])
            ->post(route('employee.pembelian.ocr.store'), [
                'receipt_token' => $token,
                'hasil_ocr' => 'Teks OCR yang sudah diperiksa',
                'id_supplier' => $this->supplier->id_supplier,
                'tanggal' => today()->toDateString(),
                'items' => [[
                    'id_persediaan' => $this->product->id_persediaan,
                    'jumlah_barang' => 2,
                    'harga_beli' => 60000,
                ]],
            ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('nota_pembelian', [
            'file_path' => $path,
            'hasil_ocr' => 'Teks OCR yang sudah diperiksa',
        ]);
        Storage::disk('local')->assertExists($path);
    }
}
