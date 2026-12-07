<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\DistanceService;
use App\Services\ShippingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Ongkir dari jarak OpenStreetMap dengan cadangan jarak kecamatan. Semua panggilan keluar dipalsukan. */
class OngkirTest extends TestCase
{
    use RefreshDatabase;

    private const OSRM = 'router.project-osrm.org/*';

    private Product $selada;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
        config(['tunika.farm' => ['lat' => '-6.1000000', 'lng' => '106.2000000'], 'tunika.osm_user_agent' => 'TunikaFarm/1.0 (uji)']);
        $this->selada = Product::where('name', 'Selada Keriting Hijau')->first();
        $this->selada->update(['stock_kg' => 100]);
    }

    private function area(string $district = 'Kecamatan Dekat 3'): Area
    {
        return Area::where('district', $district)->first(); // Dekat 3 = 12 km
    }

    private function fakeRoute(float $meters): void
    {
        Http::fake([self::OSRM => Http::response(['code' => 'Ok', 'routes' => [['distance' => $meters]]])]);
    }

    private function form(array $extra = [])
    {
        return $this->post('/pesan', $extra + [
            'name' => 'Warung Uji', 'whatsapp' => '081299990001', 'area_id' => $this->area()->id,
            'landmark' => 'Jl. Percobaan No. 1', 'delivery_date' => Order::deliveryDates()[0], 'qty' => [$this->selada->id => 1],
        ]);
    }

    private function pay(): Order
    {
        $this->post('/bayar', ['proof' => UploadedFile::fake()->image('bukti.jpg')])->assertRedirect();

        return Order::latest('id')->first();
    }

    public function test_tanpa_titik_memakai_jarak_kecamatan_dan_rumus_ongkir(): void
    {
        Http::fake();
        $this->form()->assertRedirect(route('pay.create'));
        $this->get(route('pay.create'))->assertSee('Subtotal sayur')->assertSee('perkiraan jarak kecamatan')->assertSee('Rp 49.000');

        $order = $this->pay();
        $this->assertSame([25000, 24000, 49000], [$order->subtotal, $order->shipping_fee, $order->total]); // ceil(12) x 2000
        $this->assertSame(12.0, $order->shipping_distance_km);
        $this->assertSame('kecamatan', $order->distance_source);
        $this->assertNull($order->dest_lat);
        Http::assertNothingSent();
    }

    public function test_dengan_titik_memakai_jarak_osrm_dan_server_mengabaikan_angka_browser(): void
    {
        $this->fakeRoute(7300);
        $this->form(['lat' => '-6.2345678', 'lng' => '106.9876543', 'shipping_fee' => 1, 'ongkir' => 1])->assertRedirect(route('pay.create'));
        $order = $this->pay();

        $this->assertSame(['osm', 7.3, 16000, 41000], [$order->distance_source, $order->shipping_distance_km, $order->shipping_fee, $order->total]);
        $this->assertEqualsWithDelta(-6.2345678, $order->dest_lat, 0.0000001);
        // urutan OSRM: lng,lat (kebun lalu tujuan), dengan User-Agent
        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/driving/106.2000000,-6.1000000;106.9877,-6.2346?overview=false')
            && $r->hasHeader('User-Agent', 'TunikaFarm/1.0 (uji)'));

        $this->actingAs(User::where('role', 'staf')->first())->get(route('orders.show', $order))
            ->assertSee('Lihat di peta')->assertSee('openstreetmap.org/?mlat=', false)->assertSee('dihitung lewat OpenStreetMap')->assertSee('7,3 km');
        $this->assertStringContainsString(rawurlencode('ongkir Rp 16.000'), tap($order)->update(['status' => 'diproses'])->whatsappUrl());
    }

    public function test_hasil_osrm_disimpan_di_cache(): void
    {
        $this->fakeRoute(5000);
        $service = app(DistanceService::class);
        $service->distanceKm(-6.20001, 106.30001, $this->area());
        $service->distanceKm(-6.20002, 106.30002, $this->area()); // sama setelah dibulatkan 4 desimal
        Http::assertSentCount(1);
    }

    public function test_osrm_error_atau_timeout_memakai_kecamatan(): void
    {
        Http::fake([self::OSRM => Http::response('rusak', 500)]);
        $this->assertSame(['km' => 12.0, 'source' => 'kecamatan'], app(DistanceService::class)->distanceKm(-6.2, 106.3, $this->area()));

        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake([self::OSRM => fn () => throw new ConnectionException('timeout')]);
        $this->form(['lat' => '-6.4', 'lng' => '106.4'])->assertRedirect(route('pay.create'));
        $order = $this->pay();
        $this->assertSame(['kecamatan', 24000], [$order->distance_source, $order->shipping_fee]);
    }

    public function test_pesan_1_kg_diterima_dan_jarak_di_atas_maksimal_ditolak(): void
    {
        $this->fakeRoute(40500);
        $this->form(['lat' => '-6.5', 'lng' => '106.5'])->assertSessionHasErrors('area_id');
        $this->assertStringContainsString('paling jauh 40 km', session('errors')->first('area_id'));
        $this->assertNull(session('pending_order'));

        $this->form()->assertSessionHasNoErrors()->assertRedirect(route('pay.create'));
        $this->assertEquals(1, $this->pay()->items->first()->qty_kg);
    }

    public function test_ongkir_di_bawah_minimal_dan_pembulatan(): void
    {
        $this->assertSame(10000, ShippingService::fee(1.2));
        $this->assertSame(10000, ShippingService::fee(5));
        $this->assertSame(12000, ShippingService::fee(5.1)); // ceil(5,1) = 6
        config(['tunika.ongkir.per_km' => 2500]);
        $this->assertSame(18000, ShippingService::fee(7)); // 17.500 dibulatkan ke atas
    }

    public function test_endpoint_ongkir_mengembalikan_rincian(): void
    {
        $this->postJson('/ongkir', ['area_id' => $this->area()->id, 'qty' => [$this->selada->id => 2]])
            ->assertOk()->assertExactJson(['subtotal' => 50000, 'jarak_km' => 12, 'sumber' => 'kecamatan', 'ongkir' => 24000, 'total' => 74000]);

        $this->fakeRoute(90000);
        $this->postJson('/ongkir', ['area_id' => $this->area()->id, 'lat' => -6.9, 'lng' => 106.9])
            ->assertOk()->assertJsonPath('sumber', 'osm')->assertJsonStructure(['pesan_error']);
    }

    public function test_pencarian_alamat_maksimal_5_hasil_di_cache_dengan_user_agent(): void
    {
        Http::fake(['nominatim.openstreetmap.org/*' => Http::response(array_fill(0, 7, ['display_name' => 'Jalan Uji', 'lat' => '-6.2', 'lon' => '106.3']))]);

        $this->getJson('/lokasi/cari?q=Jalan+Uji')->assertOk()->assertJsonCount(5)->assertJsonPath('0.lng', 106.3);
        $this->getJson('/lokasi/cari?q=jalan+uji')->assertOk();
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'countrycodes=id') && str_contains($r->url(), 'limit=5')
            && $r->hasHeader('User-Agent', 'TunikaFarm/1.0 (uji)'));
        $this->getJson('/lokasi/cari?q=ab')->assertStatus(422);
    }

    public function test_pencarian_alamat_gagal_memberi_pesan(): void
    {
        Http::fake(['nominatim.openstreetmap.org/*' => Http::response('', 503)]);
        $this->getJson('/lokasi/cari?q=Jalan+Uji')->assertStatus(503)->assertJsonStructure(['pesan_error']);
    }

    public function test_pesanan_whatsapp_dan_laporan_memisahkan_ongkir(): void
    {
        $customer = Customer::first();
        $customer->update(['area_id' => $this->area()->id]);
        $this->actingAs(User::where('role', 'staf')->first())->post('/admin/pesanan', [
            'customer_id' => $customer->id, 'delivery_date' => Order::deliveryDates()[0], 'qty' => [$this->selada->id => 2],
            'proof' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertSessionHasNoErrors();
        $order = Order::latest('id')->first();
        $this->assertSame([50000, 24000, 74000], [$order->subtotal, $order->shipping_fee, $order->total]);

        $owner = User::where('role', 'pemilik')->first();
        $paid = Order::paid()->whereDate('paid_at', '>=', today()->startOfMonth()->toDateString())->whereDate('paid_at', '<=', today()->toDateString())->get();
        $this->actingAs($owner)->get(route('reports.index'))->assertOk()
            ->assertViewHas('shippingIncome', $paid->sum('shipping_fee'))
            ->assertViewHas('goodsIncome', $paid->sum('subtotal'))
            ->assertViewHas('paidCount', $paid->count())
            ->assertSee('Penjualan sayur')->assertSee('Ongkir');
        $csv = $this->actingAs($owner)->get(route('reports.csv'))->streamedContent();
        $this->assertStringContainsString('"Penjualan sayur";'.$paid->sum('subtotal'), $csv);
        $this->assertStringContainsString('Ongkir;'.$paid->sum('shipping_fee'), $csv);
    }
}
