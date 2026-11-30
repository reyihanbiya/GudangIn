<?php

namespace Tests\Feature;

use App\Models\Persediaan;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CustomerCartTest extends TestCase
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

        Persediaan::query()->create([
            'id_persediaan' => 'BRG0001',
            'id_pegawai' => 'PGW0001',
            'nama_barang' => 'Semen',
            'kategori_barang' => 'Semen',
            'satuan' => 'sak',
            'stok' => 5,
            'harga_jual' => 78000,
        ]);
    }

    public function test_cart_shows_saved_items_and_quantity_stepper_updates_the_session(): void
    {
        session(['customer_cart' => ['BRG0001' => 2]]);

        $this->get(route('customer.cart.index'))
            ->assertOk()
            ->assertSee('Keranjang')
            ->assertSee('(1)')
            ->assertSee('Semen')
            ->assertSee('Checkout')
            ->assertSee('Kosongkan keranjang');

        $this->patch(route('customer.cart.update', 'BRG0001'), [
            'jumlah' => 2,
            'step' => 1,
        ])->assertRedirect();
        $this->assertEquals(3, session('customer_cart.BRG0001'));

        $this->patch(route('customer.cart.update', 'BRG0001'), [
            'jumlah' => 3,
            'step' => -1,
        ])->assertRedirect();
        $this->assertEquals(2, session('customer_cart.BRG0001'));
    }

    public function test_orders_tab_opens_order_tracking(): void
    {
        $this->get(route('customer.orders.index'))
            ->assertOk()
            ->assertSee('Lacak pesanan')
            ->assertSee('Kode pesanan / ID pengiriman');
    }

    public function test_empty_cart_matches_the_reference_empty_state(): void
    {
        $this->get(route('customer.cart.index'))
            ->assertOk()
            ->assertSee('customer-header-cart', false)
            ->assertSee('Keranjang masih kosong')
            ->assertSee('Lihat Katalog Produk')
            ->assertSee('empty-cart-illustration', false)
            ->assertDontSee('Keranjang (0)');
    }

}
