<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Aturan jumlah pesanan dan form pembeli berbasis titik peta. OSRM selalu dipalsukan. */
class OrderRulesTest extends TestCase
{
    use RefreshDatabase;

    private Product $selada;
    private Product $pakcoy;
    private Customer $buyer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        \Illuminate\Support\Facades\Storage::fake('local');
        config(['tunika.farm' => ['lat' => '-6.8800625', 'lng' => '106.7757969']]);
        Http::fake(['router.project-osrm.org/*' => Http::response(['code' => 'Ok', 'routes' => [['distance' => 5000]]])]);
        $this->selada = Product::where('name', 'Selada Keriting Hijau')->first();
        $this->pakcoy = Product::where('name', 'Pakcoy')->first();
        // Stok besar supaya yang diuji murni aturan minimal, bukan stok.
        Product::query()->update(['stock_kg' => 500]);
        $this->buyer = Customer::create(['name' => 'Warung Uji', 'whatsapp' => '081299990001', 'address' => 'Jl. Lama', 'password' => 'rahasia123']);
    }

    /** Isi form lalu, jika lolos validasi, unggah bukti supaya pesanan benar-benar tersimpan. */
    private function order(array $qty, array $override = [])
    {
        $response = $this->actingAs($this->buyer, 'customer')->post('/pesan', $override + [
            'landmark' => 'Jl. Percobaan No. 1',
            'lat' => '-6.8905', 'lng' => '106.7850',
            'delivery_date' => Order::deliveryDates()[0],
            'qty' => $qty,
        ]);

        if (! session()->has('pending_order')) {
            return $response;
        }

        return $this->post('/bayar', ['proof' => UploadedFile::fake()->image('bukti.jpg')]);
    }

    public function test_pesan_1_kg_diterima(): void
    {
        $this->order([$this->selada->id => 1])->assertRedirect();
        $this->assertDatabaseHas('orders', ['status' => 'menunggu_verifikasi', 'source' => 'website']);
    }

    public function test_kurang_dari_1_kg_per_sayur_ditolak(): void
    {
        $this->order([$this->selada->id => 5, $this->pakcoy->id => '0,5'])
            ->assertSessionHasErrors(['qty.'.$this->pakcoy->id => 'Jumlah Pakcoy minimal 1 kg.']);
        $this->assertDatabaseCount('orders', Order::count());
    }

    public function test_tanpa_titik_peta_ditolak(): void
    {
        $this->order([$this->selada->id => 10], ['lat' => '', 'lng' => ''])
            ->assertSessionHasErrors(['lat' => 'Tandai lokasi pengiriman pada peta.']);
    }

    public function test_jumlah_desimal_satu_angka_boleh_dua_angka_tidak(): void
    {
        $this->order([$this->selada->id => '10,5'])->assertRedirect();
        $this->assertDatabaseHas('orders', ['subtotal' => 262500, 'total' => 272500]);

        $this->order([$this->selada->id => '10,55'])
            ->assertSessionHasErrors('qty.'.$this->selada->id);
    }

    public function test_tidak_boleh_melebihi_stok(): void
    {
        $this->selada->update(['stock_kg' => 12]);
        $this->order([$this->selada->id => 15])->assertSessionHasErrors('qty.'.$this->selada->id);
    }

    public function test_harga_sama_untuk_semua_pembeli(): void
    {
        foreach (range(1, 3) as $i) {
            $buyer = Customer::create(['name' => "Pembeli $i", 'whatsapp' => '08129999000'.$i, 'address' => 'x', 'password' => 'rahasia123']);
            $this->actingAs($buyer, 'customer')->post('/pesan', [
                'landmark' => 'Dekat warung', 'lat' => '-6.8905', 'lng' => '106.7850',
                'delivery_date' => Order::deliveryDates()[0], 'qty' => [$this->selada->id => 10],
            ])->assertRedirect(route('pay.create'));
            $this->post('/bayar', ['proof' => UploadedFile::fake()->image('bukti.jpg')])->assertRedirect();
        }
        $this->assertSame(3, Order::where('subtotal', 250000)->where('total', 260000)->whereHas('customer', fn ($q) => $q->where('name', 'like', 'Pembeli %'))->count());
    }

    public function test_patokan_dan_koordinat_disimpan_ke_pelanggan(): void
    {
        $this->order([$this->selada->id => 10], ['landmark' => 'Pagar biru dekat masjid'])->assertRedirect();

        $customer = $this->buyer->fresh();
        $this->assertSame('Pagar biru dekat masjid', $customer->address);
        $this->assertEqualsWithDelta(-6.8905, (float) $customer->latitude, 0.0001);
    }

    public function test_patokan_wajib_diisi(): void
    {
        $this->order([$this->selada->id => 10], ['landmark' => ''])
            ->assertSessionHasErrors('landmark');
    }

    public function test_halaman_katalog_alur_klik_sayur_dan_tombol_jumlah_di_langkah_3(): void
    {
        $html = $this->actingAs($this->buyer, 'customer')->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('product-pick-input', $html);
        $this->assertStringContainsString('name="landmark"', $html);
        // tombol + dan - ada di bagian jumlah (satu pasang per sayur), tidak ada di kartu katalog
        $this->assertSame(2 * \App\Models\Product::where('is_active', true)->count(), substr_count($html, 'data-qty-step="'));
        $this->assertStringNotContainsString('data-step=', $html);
        // batas stok pada tiap kolom jumlah harus valid, karena skrip memakainya untuk tombol tambah
        $this->assertSame(\App\Models\Product::where('is_active', true)->count(), preg_match_all('/id="qty-\d+"[^>]*?\smax="\d+(\.\d+)?"/s', $html));
        $this->assertStringNotContainsString('name="type"', $html);
        $this->assertStringNotContainsString('Resto', $html);
        $this->assertStringNotContainsString('Gulir ke bawah', $html);
    }
}
