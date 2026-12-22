<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiPelangganPesananTest extends TestCase
{
    use RefreshDatabase;

    private User $staf;
    private Customer $budi;
    private Product $selada;

    protected function setUp(): void
    {
        parent::setUp();
        $this->staf = User::create(['name' => 'Staf', 'email' => 'staf@uji.id', 'password' => 'rahasia123', 'role' => 'staf']);
        $this->budi = Customer::create(['name' => 'Budi', 'whatsapp' => '081200000001', 'address' => 'Jl. Uji 1', 'password' => 'rahasia123']);
        $this->selada = Product::create(['name' => 'Selada', 'price_per_kg' => 25000, 'stock_kg' => 100, 'min_stock_kg' => 10]);
    }

    private function pesanan(string $code, string $status = 'diproses', ?Customer $customer = null): Order
    {
        $order = Order::create([
            'code' => $code,
            'customer_id' => ($customer ?? $this->budi)->id,
            'delivery_date' => '2026-12-23',
            'status' => $status,
            'payment_status' => 'lunas',
            'payment_proof' => 'bukti/rahasia.jpg',
            'source' => 'website',
            'subtotal' => 50000,
            'shipping_fee' => 10000,
            'shipping_distance_km' => 4.5,
            'total' => 60000,
        ]);
        $order->items()->create(['product_id' => $this->selada->id, 'qty_kg' => 2, 'price_per_kg' => 25000, 'subtotal' => 50000]);

        return $order;
    }

    public function test_tamu_mendapat_401(): void
    {
        $this->pesanan('TF-0001');

        foreach (['/api/pelanggan', "/api/pelanggan/{$this->budi->id}", '/api/pesanan', '/api/pesanan/TF-0001', '/api/pesanan/TIDAK-ADA'] as $url) {
            $this->getJson($url)->assertUnauthorized();
            $this->get($url)->assertUnauthorized();
        }
    }

    public function test_akun_pelanggan_tidak_boleh_mengakses(): void
    {
        $this->actingAs($this->budi, 'customer');
        // actingAs mengubah guard bawaan; kembalikan seperti permintaan asli.
        auth()->shouldUse('web');

        $this->getJson('/api/pelanggan')->assertUnauthorized();
    }

    public function test_data_pelanggan_tanpa_password(): void
    {
        $this->pesanan('TF-0001');
        $expected = ['id' => $this->budi->id, 'nama' => 'Budi', 'whatsapp' => '081200000001', 'alamat' => 'Jl. Uji 1', 'jumlah_pesanan' => 1];

        $this->actingAs($this->staf)->getJson("/api/pelanggan/{$this->budi->id}")
            ->assertOk()->assertExactJson(['data' => $expected]);

        $this->getJson('/api/pelanggan')->assertOk()->assertJsonPath('data.0', $expected);
    }

    public function test_detail_pesanan_tanpa_bukti_transfer(): void
    {
        $this->pesanan('TF-0001');

        $response = $this->actingAs($this->staf)->getJson('/api/pesanan/TF-0001')->assertOk();

        $response->assertExactJson(['data' => [
            'kode' => 'TF-0001',
            'pelanggan' => ['id' => $this->budi->id, 'nama' => 'Budi'],
            'tanggal_kirim' => '2026-12-23',
            'status' => 'diproses',
            'status_bayar' => 'lunas',
            'rincian' => [['sayur' => 'Selada', 'jumlah_kg' => 2, 'harga_per_kg' => 25000, 'subtotal' => 50000]],
            'subtotal' => 50000,
            'ongkir' => 10000,
            'jarak_km' => 4.5,
            'total' => 60000,
        ]]);
        $this->assertStringNotContainsString('rahasia.jpg', $response->getContent());
    }

    public function test_filter_status_dan_pencarian(): void
    {
        $sari = Customer::create(['name' => 'Sari', 'whatsapp' => '081200000002', 'password' => 'rahasia123']);
        $this->pesanan('TF-0001', 'diproses');
        $this->pesanan('TF-0002', 'selesai');
        $this->pesanan('TF-0003', 'selesai', $sari);
        $this->actingAs($this->staf);

        $this->getJson('/api/pesanan?status=selesai')->assertJsonPath('meta.total', 2);
        $this->getJson('/api/pesanan?search=0001')->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.kode', 'TF-0001');
        $this->getJson('/api/pesanan?search=sari')->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.kode', 'TF-0003');
        // Status tetap berlaku saat digabung dengan pencarian.
        $this->getJson('/api/pesanan?status=diproses&search=sari')->assertJsonPath('meta.total', 0);
        $this->getJson('/api/pesanan?status[]=x')->assertUnprocessable();
    }

    public function test_paginasi_10_per_halaman(): void
    {
        foreach (range(1, 11) as $i) {
            $this->pesanan(sprintf('TF-%04d', $i));
            Customer::create(['name' => "Pembeli {$i}", 'whatsapp' => '0813000000'.str_pad($i, 2, '0', STR_PAD_LEFT), 'password' => 'rahasia123']);
        }
        $this->actingAs($this->staf);

        $this->getJson('/api/pesanan')->assertJsonCount(10, 'data')->assertJsonPath('meta.total', 11);
        $this->getJson('/api/pesanan?page=2')->assertJsonCount(1, 'data');
        $this->getJson('/api/pelanggan')->assertJsonCount(10, 'data')->assertJsonPath('meta.total', 12);
    }

    public function test_data_tidak_ditemukan_404_json(): void
    {
        $this->actingAs($this->staf);

        $this->get('/api/pelanggan/999')->assertNotFound()->assertExactJson(['message' => 'Pelanggan tidak ditemukan.']);
        $this->get('/api/pesanan/TIDAK-ADA')->assertNotFound()->assertExactJson(['message' => 'Pesanan tidak ditemukan.']);
    }
}
