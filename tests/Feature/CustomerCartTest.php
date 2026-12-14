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
            ->assertSee('Pilih semua')
            ->assertSee('selected_items[]')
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

    public function test_cart_quantity_rejects_missing_nonpositive_and_overstock_values_with_field_errors(): void
    {
        $this->post(route('customer.cart.store'), [
            'id_persediaan' => 'BRG0001',
            'jumlah' => '',
        ])->assertSessionHasErrors(['jumlah' => 'Wajib diisi!']);

        foreach ([0, -1, 6] as $quantity) {
            $this->post(route('customer.cart.store'), [
                'id_persediaan' => 'BRG0001',
                'jumlah' => $quantity,
            ])->assertSessionHasErrors(['jumlah' => 'Stok tidak mencukupi']);
        }

        session(['customer_cart' => ['BRG0001' => 2]]);
        $this->patch(route('customer.cart.update', 'BRG0001'), [
            'jumlah' => '',
        ])->assertSessionHasErrors(['jumlah' => 'Wajib diisi!']);
        $this->patch(route('customer.cart.update', 'BRG0001'), [
            'jumlah' => 6,
        ])->assertSessionHasErrors(['jumlah' => 'Stok tidak mencukupi']);
    }

    public function test_customer_can_select_only_some_cart_items_for_checkout(): void
    {
        Persediaan::query()->create([
            'id_persediaan' => 'BRG0002',
            'id_pegawai' => 'PGW0001',
            'nama_barang' => 'Paku',
            'kategori_barang' => 'Material bangunan',
            'satuan' => 'kg',
            'stok' => 10,
            'harga_jual' => 12000,
        ]);
        session(['customer_cart' => [
            'BRG0001' => 2,
            'BRG0002' => 1,
        ]]);

        $this->post(route('customer.cart.checkout'), [
            'selected_items' => ['BRG0002'],
        ])->assertRedirect(route('customer.checkout'));

        $this->assertSame(['BRG0002'], session('customer_checkout_selection'));
        $this->get(route('customer.checkout'))
            ->assertOk()
            ->assertSee('Paku')
            ->assertDontSee('Semen')
            ->assertDontSee('name="jenis_pengiriman" value="pengiriman" checked', false)
            ->assertDontSee('name="metode_pembayaran" value="bank_transfer" checked', false);
    }

    public function test_checkout_requires_customer_to_choose_delivery_and_payment_methods(): void
    {
        session([
            'customer_cart' => ['BRG0001' => 1],
            'customer_checkout_selection' => ['BRG0001'],
        ]);

        $this->from(route('customer.checkout'))
            ->post(route('customer.checkout.store'), [
                'nama_pelanggan' => 'Pelanggan',
                'no_hp' => '081234567890',
            ])
            ->assertRedirect(route('customer.checkout'))
            ->assertSessionHasErrors([
                'jenis_pengiriman' => 'Wajib diisi!',
                'metode_pembayaran' => 'Wajib diisi!',
            ]);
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
