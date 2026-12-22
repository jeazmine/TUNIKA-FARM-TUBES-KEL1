<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductionTable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiProdukMejaTest extends TestCase
{
    use RefreshDatabase;

    private User $staf;

    private Product $selada;

    protected function setUp(): void
    {
        parent::setUp();

        $this->staf = User::create([
            'name' => 'Staf',
            'email' => 'staf@uji.id',
            'password' => 'rahasia123',
            'role' => 'staf',
        ]);
        $this->selada = Product::create([
            'name' => 'Selada',
            'price_per_kg' => 25000,
            'stock_kg' => 12.5,
            'min_stock_kg' => 5,
        ]);
    }

    public function test_produk_aktif_dapat_dilihat_publik_dengan_struktur_json(): void
    {
        Product::create([
            'name' => 'Pakcoy',
            'price_per_kg' => 30000,
            'stock_kg' => 8,
            'min_stock_kg' => 5,
            'is_active' => false,
        ]);

        $expected = [
            'id' => $this->selada->id,
            'nama' => 'Selada',
            'harga_per_kg' => 25000,
            'stok_kg' => 12.5,
            'foto_url' => null,
        ];

        $this->getJson('/api/produk')
            ->assertOk()
            ->assertJsonPath('data.0', $expected)
            ->assertJsonCount(1, 'data');

        $this->getJson("/api/produk/{$this->selada->id}")
            ->assertOk()
            ->assertExactJson(['data' => $expected]);
    }

    public function test_produk_mendukung_pencarian_dan_paginasi_10(): void
    {
        foreach (range(1, 10) as $number) {
            Product::create([
                'name' => "Sayur {$number}",
                'price_per_kg' => 20000,
                'stock_kg' => 4,
                'min_stock_kg' => 1,
            ]);
        }

        $this->getJson('/api/produk')
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.total', 11);

        $this->getJson('/api/produk?search=Selada')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama', 'Selada');
    }

    public function test_produk_tidak_ada_menghasilkan_404_json(): void
    {
        $this->get('/api/produk/999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Data tidak ditemukan']);
    }

    public function test_meja_dilindungi_dan_mengembalikan_struktur_json(): void
    {
        $table = ProductionTable::create([
            'number' => 1,
            'product_id' => $this->selada->id,
            'planted_at' => today()->subDays(10),
            'is_active' => true,
        ]);
        foreach (range(2, 11) as $number) {
            ProductionTable::create([
                'number' => $number,
                'product_id' => $this->selada->id,
                'is_active' => true,
            ]);
        }

        $this->get('/api/meja')->assertUnauthorized();
        $this->get("/api/meja/{$table->id}")->assertUnauthorized();

        $expected = [
            'nomor' => 1,
            'sayur' => 'Selada',
            'status' => 'tanam',
            'tanggal_tanam' => today()->subDays(10)->toDateString(),
            'perkiraan_siap_panen' => today()->addDays(35)->toDateString(),
        ];

        $this->actingAs($this->staf)->getJson('/api/meja')
            ->assertOk()
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('meta.total', 11)
            ->assertJsonPath('data.0', $expected);

        $this->getJson("/api/meja/{$table->id}")
            ->assertOk()
            ->assertExactJson(['data' => $expected]);
    }

    public function test_meja_mendukung_pencarian_dan_404_untuk_id_tidak_ada(): void
    {
        ProductionTable::create([
            'number' => 1,
            'product_id' => $this->selada->id,
            'is_active' => true,
        ]);

        $this->actingAs($this->staf);
        $this->getJson('/api/meja?search=Selada')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->get('/api/meja/999')
            ->assertNotFound()
            ->assertExactJson(['message' => 'Data tidak ditemukan']);
    }
}
