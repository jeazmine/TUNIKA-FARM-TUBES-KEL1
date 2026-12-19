<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Link status unik dan unggah ulang bukti. */
class OrderStatusLinkTest extends TestCase
{
    use RefreshDatabase;

    private Product $selada;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        Storage::fake('local');
        config(['tunika.farm' => ['lat' => '-6.8800625', 'lng' => '106.7757969']]);
        \Illuminate\Support\Facades\Http::fake(['router.project-osrm.org/*' => \Illuminate\Support\Facades\Http::response(['code' => 'Ok', 'routes' => [['distance' => 5000]]])]);
        $this->selada = Product::where('name', 'Selada Keriting Hijau')->first();
        $this->selada->update(['stock_kg' => 100]);
    }

    private function placeOrder(): Order
    {
        $buyer = Customer::create(['name' => 'Warung Uji', 'whatsapp' => '081299990001', 'address' => 'x', 'password' => 'rahasia123']);
        $this->actingAs($buyer, 'customer')->post('/pesan', [
            'landmark' => 'Pagar biru rahasia', 'lat' => '-6.8905', 'lng' => '106.7850',
            'delivery_date' => Order::deliveryDates()[0], 'qty' => [$this->selada->id => 10], 'notes' => 'catatan pribadi',
        ])->assertRedirect(route('pay.create'));
        $this->post('/bayar', ['proof' => UploadedFile::fake()->image('b.jpg')])->assertRedirect();

        return Order::latest('id')->first();
    }

    public function test_pesanan_punya_token_dan_halaman_status_menyamarkan_data(): void
    {
        $order = $this->placeOrder();
        $this->assertSame(32, strlen($order->track_token));

        $this->actingAs($order->customer, 'customer')->get('/pesanan/'.$order->track_token)->assertOk()
            ->assertSee($order->code)->assertSee('Menunggu verifikasi')->assertSee('0812****0001')
            ->assertSee('Pagar biru rahasia')
            ->assertDontSee('081299990001');
    }

    public function test_token_salah_404_dan_semua_pesanan_lama_punya_token(): void
    {
        $this->get('/pesanan/'.str_repeat('a', 32))->assertNotFound();
        $this->get('/pesanan/pendek')->assertNotFound();
        $this->assertSame(0, Order::whereNull('track_token')->count());
    }

    public function test_pesanan_ditolak_bisa_unggah_ulang_dan_stok_ditahan_lagi(): void
    {
        $order = $this->placeOrder();
        $staf = \App\Models\User::where('role', 'staf')->first();
        $this->actingAs($staf)->patch(route('orders.payment.reject', $order), ['reason' => 'Nominal kurang']);
        auth()->logout();
        $this->assertEquals(100, $this->selada->fresh()->stock_kg);

        $this->actingAs($order->customer, 'customer')->get('/pesanan/'.$order->track_token)->assertSee('Unggah ulang bukti transfer')->assertSee('Nominal kurang');
        $this->actingAs($order->customer, 'customer')->post('/pesanan/'.$order->track_token.'/bukti', [])->assertSessionHasErrors('proof');
        $this->actingAs($order->customer, 'customer')->post('/pesanan/'.$order->track_token.'/bukti', ['proof' => UploadedFile::fake()->image('baru.png')])->assertRedirect();

        $this->assertSame('menunggu_verifikasi', $order->fresh()->status);
        $this->assertEquals(90, $this->selada->fresh()->stock_kg);
    }

    public function test_pesanan_yang_tidak_ditolak_tidak_bisa_unggah_ulang(): void
    {
        $order = $this->placeOrder();
        $this->actingAs($order->customer, 'customer')->post('/pesanan/'.$order->track_token.'/bukti', ['proof' => UploadedFile::fake()->image('x.png')]);
        $this->assertEquals(90, $this->selada->fresh()->stock_kg);
    }

    public function test_tombol_wa_memakai_nomor_62_dan_template_status(): void
    {
        $order = $this->placeOrder();
        $staf = \App\Models\User::where('role', 'staf')->first();

        // menunggu verifikasi: belum ada template
        $this->actingAs($staf)->get(route('orders.show', $order))->assertDontSee('Kabari pelanggan via WA');

        $this->actingAs($staf)->patch(route('orders.payment.verify', $order))
            ->assertRedirect(route('orders.show', $order))->assertSessionHas('success', 'Pembayaran dikonfirmasi. Kabari pelanggan?');
        $order->refresh();

        $url = $order->whatsappUrl();
        $this->assertStringStartsWith('https://wa.me/6281299990001?text=', $url);
        $text = urldecode(substr($url, strlen('https://wa.me/6281299990001?text=')));
        $this->assertStringContainsString("Halo Warung Uji", $text);
        $this->assertStringContainsString("pesanan {$order->code} sudah kami terima", $text);
        $this->assertStringContainsString(url('/pesanan/'.$order->track_token), $text);
        $this->actingAs($staf)->get(route('orders.show', $order))->assertSee('Kabari pelanggan via WA')->assertSee('target="_blank"', false);

        $order->update(['status' => 'dikirim']);
        $this->assertStringContainsString('dalam perjalanan', urldecode($order->fresh()->whatsappUrl()));

        $order->update(['status' => 'ditolak', 'payment_reject_note' => 'Nominal kurang']);
        $this->assertStringContainsString('Nominal kurang', urldecode($order->fresh()->whatsappUrl()));

        $order->update(['status' => 'selesai']);
        $this->assertNull($order->fresh()->whatsappUrl());
    }
}
