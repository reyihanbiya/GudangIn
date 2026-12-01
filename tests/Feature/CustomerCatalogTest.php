<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CustomerCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('persediaan', function (Blueprint $table): void {
            $table->string('id_persediaan', 10)->primary();
            $table->string('id_pegawai', 10);
            $table->string('nama_barang', 100);
            $table->string('kategori_barang', 50)->nullable();
            $table->string('satuan', 20)->default('unit');
            $table->decimal('stok', 15, 3)->default(0);
            $table->decimal('harga_jual', 15, 2)->nullable();
        });

        Schema::create('detail_penjualan', function (Blueprint $table): void {
            $table->increments('id_detail');
            $table->string('id_penjualan', 10);
            $table->string('id_persediaan', 10);
            $table->decimal('jumlah_barang', 15, 3);
        });

        $this->createProduct('BRG0001', 'Semen Terlaris', 'Semen');
        $this->createProduct('BRG0002', 'Besi Terlaris', 'Besi');
        $this->createProduct('BRG0003', 'Cat Belum Terjual', 'Cat');
        $this->createProduct('BRG0004', 'Kuas Cat', 'Alat');
        $this->createProduct('BRG0005', 'Material Tambahan', 'Material');
        $this->createProduct('BRG0006', 'Paku Beton', 'Paku');

        DB::table('detail_penjualan')->insert([
            ['id_penjualan' => 'JUAL0001', 'id_persediaan' => 'BRG0001', 'jumlah_barang' => 12],
            ['id_penjualan' => 'JUAL0002', 'id_persediaan' => 'BRG0002', 'jumlah_barang' => 5],
        ]);
    }

    public function test_home_recommends_best_sellers_and_explore_shows_the_full_catalog(): void
    {
        $this->get(route('customer.products.index'))
            ->assertOk()
            ->assertSeeInOrder(['Semen Terlaris', 'Besi Terlaris'])
            ->assertDontSee('Cat Belum Terjual')
            ->assertDontSee('Material pilihan.')
            ->assertDontSee('featured-product-card')
            ->assertSee('bestseller-donut', false)
            ->assertSee('conic-gradient', false)
            ->assertDontSee('Lihat koleksi')
            ->assertDontSee('<small>Akun</small>', false);

        $this->get(route('customer.products.index', ['mode' => 'jelajahi']))
            ->assertOk()
            ->assertSee('Semen Terlaris')
            ->assertSee('Besi Terlaris')
            ->assertSee('Cat Belum Terjual')
            ->assertDontSee('product-visual')
            ->assertDontSee('Urutkan')
            ->assertDontSee('<select id="sort"', false);
    }

    public function test_explore_route_redirects_to_the_catalog_view(): void
    {
        $this->get(route('customer.explore'))
            ->assertRedirect(route('customer.products.index', ['mode' => 'jelajahi']));
    }

    public function test_dashboard_explains_when_there_are_no_sales_to_recommend(): void
    {
        DB::table('detail_penjualan')->delete();

        $this->get(route('customer.products.index'))
            ->assertOk()
            ->assertSee('Rekomendasi segera hadir')
            ->assertSee('Barang terlaris akan tampil setelah ada transaksi penjualan.');
    }

    public function test_explore_product_opens_its_details_before_adding_to_cart(): void
    {
        $this->get(route('customer.products.show', 'BRG0001'))
            ->assertOk()
            ->assertSee('Semen Terlaris')
            ->assertSee('Tambahkan ke Keranjang')
            ->assertSee('🪣');
    }

    public function test_tools_material_and_nails_use_category_specific_icons(): void
    {
        $this->get(route('customer.products.index', ['mode' => 'jelajahi']))
            ->assertOk()
            ->assertSee('class="category-icon">🛠️</span>', false)
            ->assertSee('class="category-icon">🪨</span>', false)
            ->assertSee('class="category-icon">📌</span>', false);

        $this->get(route('customer.products.show', 'BRG0004'))->assertSee('🛠️');
        $this->get(route('customer.products.show', 'BRG0005'))->assertSee('🪨');
        $this->get(route('customer.products.show', 'BRG0006'))->assertSee('📌');
    }

    private function createProduct(string $id, string $name, string $category): void
    {
        \App\Models\Persediaan::query()->create([
            'id_persediaan' => $id,
            'id_pegawai' => 'PGW0001',
            'nama_barang' => $name,
            'kategori_barang' => $category,
            'satuan' => 'sak',
            'stok' => 20,
            'harga_jual' => 75000,
        ]);
    }
}
