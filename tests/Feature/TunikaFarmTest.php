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

    public function test_pembeli_login_bisa_memesan(): void
    {
        $selada = Product::where('name', 'Selada Keriting Hijau')->first();

        \Illuminate\Support\Facades\Storage::fake('local');
        config(['tunika.farm' => ['lat' => '-6.8800625', 'lng' => '106.7757969']]);
        \Illuminate\Support\Facades\Http::fake(['router.project-osrm.org/*' => \Illuminate\Support\Facades\Http::response(['code' => 'Ok', 'routes' => [['distance' => 5000]]])]);
        $buyer = \App\Models\Customer::create(['name' => 'Warung Uji', 'whatsapp' => '081299990001', 'address' => 'x', 'password' => 'rahasia123']);
        $this->actingAs($buyer, 'customer')->post('/pesan', [
            'landmark' => 'Jl. Percobaan No. 1', 'lat' => '-6.8905', 'lng' => '106.7850',
            'delivery_date' => Order::deliveryDates()[0],
            'qty' => [$selada->id => 10],
        ])->assertRedirect(route('pay.create'));
        $this->post('/bayar', ['proof' => \Illuminate\Http\UploadedFile::fake()->image('bukti.jpg')])->assertRedirect();

        $this->assertDatabaseHas('orders', ['subtotal' => 250000, 'status' => 'menunggu_verifikasi', 'source' => 'website']);
    }

    public function test_verifikasi_pembayaran_mengubah_status_menjadi_diproses(): void
    {
        $staf = User::where('role', 'staf')->first();
        $order = Order::where('status', 'menunggu_verifikasi')->first();

        $this->actingAs($staf)->patch(route('orders.payment.verify', $order));

        $this->assertSame('diproses', $order->fresh()->status);
        $this->assertSame('lunas', $order->fresh()->payment_status);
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
