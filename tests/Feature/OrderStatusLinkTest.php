<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Link status unik, lupa kode, dan unggah ulang bukti. */
class OrderStatusLinkTest extends TestCase
{
    use RefreshDatabase;

    private Product $selada;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
        $this->selada = Product::where('name', 'Selada Keriting Hijau')->first();
        $this->selada->update(['stock_kg' => 100]);
    }

    private function placeOrder(): Order
    {
        $this->post('/pesan', [
            'name' => 'Warung Uji', 'whatsapp' => '081299990001',
            'area_id' => Area::where('district', 'Kecamatan Dekat 2')->value('id'), 'landmark' => 'Pagar biru rahasia',
            'delivery_date' => Order::deliveryDates()[0], 'qty' => [$this->selada->id => 10], 'notes' => 'catatan pribadi',
        ])->assertRedirect(route('pay.create'));
        $this->post('/bayar', ['proof' => UploadedFile::fake()->image('b.jpg')])->assertRedirect();

        return Order::latest('id')->first();
    }

    public function test_pesanan_punya_token_dan_halaman_status_menyamarkan_data(): void
    {
        $order = $this->placeOrder();
        $this->assertSame(32, strlen($order->track_token));

        $this->get('/pesanan/'.$order->track_token)->assertOk()
            ->assertSee($order->code)->assertSee('Menunggu verifikasi')->assertSee('0812****0001')
            ->assertSee('Kecamatan Dekat 2, Kota Contoh A')
            ->assertDontSee('081299990001')->assertDontSee('Pagar biru rahasia');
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

        $this->get('/pesanan/'.$order->track_token)->assertSee('Unggah ulang bukti transfer')->assertSee('Nominal kurang');
        $this->post('/pesanan/'.$order->track_token.'/bukti', [])->assertSessionHasErrors('proof');
        $this->post('/pesanan/'.$order->track_token.'/bukti', ['proof' => UploadedFile::fake()->image('baru.png')])->assertRedirect();

        $this->assertSame('menunggu_verifikasi', $order->fresh()->status);
        $this->assertEquals(90, $this->selada->fresh()->stock_kg);
    }

    public function test_pesanan_yang_tidak_ditolak_tidak_bisa_unggah_ulang(): void
    {
        $order = $this->placeOrder();
        $this->post('/pesanan/'.$order->track_token.'/bukti', ['proof' => UploadedFile::fake()->image('x.png')]);
        $this->assertEquals(90, $this->selada->fresh()->stock_kg);
    }

    public function test_lupa_kode_hanya_menampilkan_data_ringkas(): void
    {
        $order = $this->placeOrder();

        $this->post('/cek-pesanan/lupa-kode', ['forgot_wa' => '+62 812-9999-0001'])->assertOk()
            ->assertSee($order->code)->assertSee('Rp 260.000')->assertSee('Lihat detail')
            ->assertDontSee('Pagar biru rahasia')->assertDontSee('catatan pribadi')->assertDontSee('bukti-bayar');

        $this->post('/cek-pesanan/lupa-kode', ['forgot_wa' => '081200000000'])->assertOk()->assertSee('Belum ada pesanan dengan nomor ini');
        $this->post('/cek-pesanan/lupa-kode', ['forgot_wa' => '123'])->assertSessionHasErrors('forgot_wa');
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
