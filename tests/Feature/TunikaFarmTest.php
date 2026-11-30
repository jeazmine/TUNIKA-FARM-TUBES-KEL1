<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tes otomatis alur utama. Jalankan: php artisan test
 */
class TunikaFarmTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_pembeli_bisa_membuka_katalog_tanpa_login(): void
    {
        $this->get('/')->assertOk()->assertSee('Selada Keriting Hijau');
    }

    public function test_pembeli_bisa_memesan_tanpa_login(): void
    {
        $selada = Product::where('name', 'Selada Keriting Hijau')->first();

        $this->post('/pesan', [
            'name' => 'Warung Uji',
            'type' => 'Resto',
            'whatsapp' => '081299990001',
            'address' => 'Jl. Percobaan No. 1',
            'delivery_date' => Order::deliveryDates()[0],
            'qty' => [$selada->id => 10],
        ])->assertRedirect();

        $this->assertDatabaseHas('orders', ['total' => 250000, 'status' => 'baru', 'source' => 'website']);
    }

    public function test_jumlah_harus_kelipatan_5_kg(): void
    {
        $selada = Product::first();

        $this->post('/pesan', [
            'name' => 'Warung Uji', 'type' => 'Resto', 'whatsapp' => '081299990001',
            'address' => 'Jl. Percobaan No. 1', 'delivery_date' => Order::deliveryDates()[0],
            'qty' => [$selada->id => 7],
        ])->assertSessionHasErrors('qty.'.$selada->id);
    }

    public function test_konfirmasi_pesanan_mengurangi_stok(): void
    {
        $staf = User::where('role', 'staf')->first();
        $order = Order::with('items')->where('status', 'baru')->first();
        $item = $order->items->first();
        $before = Product::find($item->product_id)->stock_kg;

        $this->actingAs($staf)->patch(route('orders.status', $order), ['status' => 'dikonfirmasi']);

        $this->assertSame('dikonfirmasi', $order->fresh()->status);
        $this->assertEquals($before - $item->qty_kg, Product::find($item->product_id)->stock_kg);
    }

    public function test_staf_tidak_bisa_membuka_laporan_keuangan(): void
    {
        $staf = User::where('role', 'staf')->first();

        $this->actingAs($staf)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($staf)->get(route('users.index'))->assertForbidden();
    }

    public function test_pemilik_bisa_export_laporan(): void
    {
        $pemilik = User::where('role', 'pemilik')->first();

        $this->actingAs($pemilik)->get(route('reports.index'))->assertOk();
        $this->actingAs($pemilik)->get(route('reports.csv'))->assertOk()->assertDownload();
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }
}
