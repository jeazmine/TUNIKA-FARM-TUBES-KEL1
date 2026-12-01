<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Minimal pesanan berdasarkan jarak area pembeli. */
class AreaRulesTest extends TestCase
{
    use RefreshDatabase;

    private Product $selada;
    private Product $pakcoy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        \Illuminate\Support\Facades\Storage::fake('local');
        $this->selada = Product::where('name', 'Selada Keriting Hijau')->first();
        $this->pakcoy = Product::where('name', 'Pakcoy')->first();
        // Stok besar supaya yang diuji murni aturan minimal, bukan stok.
        Product::query()->update(['stock_kg' => 500]);
    }

    /** Isi form lalu, jika lolos validasi, unggah bukti supaya pesanan benar-benar tersimpan. */
    private function order(?string $district, array $qty, string $landmark = 'Jl. Percobaan No. 1')
    {
        $response = $this->post('/pesan', [
            'name' => 'Warung Uji', 'whatsapp' => '081299990001',
            'area_id' => $district ? Area::where('district', $district)->value('id') : '',
            'landmark' => $landmark,
            'delivery_date' => Order::deliveryDates()[0],
            'qty' => $qty,
        ]);

        if (! session()->has('pending_order')) {
            return $response;
        }

        return $this->post('/bayar', ['proof' => \Illuminate\Http\UploadedFile::fake()->image('bukti.jpg')]);
    }

    public function test_5_km_pesan_9_kg_ditolak(): void
    {
        $this->order('Kecamatan Dekat 2', [$this->selada->id => 9])
            ->assertSessionHasErrors(['qty' => 'Total pesanan minimal 10 kg untuk Kecamatan Dekat 2 (5 km). Pesananmu baru 9 kg.']);
        $this->assertDatabaseMissing('customers', ['whatsapp' => '081299990001']);
    }

    public function test_5_km_pesan_10_kg_selada_berhasil_rp_250000(): void
    {
        $this->order('Kecamatan Dekat 2', [$this->selada->id => 10])->assertRedirect();
        $this->assertDatabaseHas('orders', ['total' => 250000, 'status' => 'menunggu_verifikasi', 'source' => 'website']);
    }

    public function test_tepat_20_km_pesan_10_kg_berhasil(): void
    {
        $this->order('Kecamatan Batas', [$this->selada->id => 10])->assertRedirect();
        $this->assertDatabaseHas('orders', ['total' => 250000]);
    }

    public function test_22_km_pesan_40_kg_ditolak(): void
    {
        $this->order('Kecamatan Jauh 1', [$this->selada->id => 40])
            ->assertSessionHasErrors(['qty' => 'Total pesanan minimal 50 kg untuk Kecamatan Jauh 1 (22 km). Pesananmu baru 40 kg.']);
    }

    public function test_30_km_selada_40_dan_pakcoy_10_berhasil_karena_total_50(): void
    {
        $this->order('Kecamatan Jauh 3', [$this->selada->id => 40, $this->pakcoy->id => 10])->assertRedirect();
        $this->assertDatabaseHas('orders', ['total' => 40 * 25000 + 10 * 22000]);
    }

    public function test_tanpa_kecamatan_ditolak(): void
    {
        $this->order(null, [$this->selada->id => 10])
            ->assertSessionHasErrors(['area_id' => 'Pilih kota dan kecamatan pengiriman.']);
    }

    public function test_jumlah_desimal_satu_angka_boleh_dua_angka_tidak(): void
    {
        $this->order('Kecamatan Dekat 2', [$this->selada->id => '10,5'])->assertRedirect();
        $this->assertDatabaseHas('orders', ['total' => 262500]);

        $this->order('Kecamatan Dekat 2', [$this->selada->id => '10,55'])
            ->assertSessionHasErrors('qty.'.$this->selada->id);
    }

    public function test_tidak_boleh_melebihi_stok(): void
    {
        $this->selada->update(['stock_kg' => 12]);
        $this->order('Kecamatan Dekat 2', [$this->selada->id => 15])->assertSessionHasErrors('qty.'.$this->selada->id);
    }

    public function test_staf_ditolak_membuka_area_pengiriman(): void
    {
        $staf = User::where('role', 'staf')->first();
        $this->actingAs($staf)->get('/admin/area-pengiriman')->assertForbidden();
        $this->actingAs($staf)->post('/admin/area-pengiriman', ['city' => 'X', 'district' => 'Y', 'distance_km' => 3])->assertForbidden();
    }

    public function test_pemilik_bisa_kelola_area_dan_area_terpakai_tidak_bisa_dihapus(): void
    {
        $owner = User::where('role', 'pemilik')->first();
        $this->actingAs($owner)->get('/admin/area-pengiriman')->assertOk()->assertSee('Kecamatan Dekat 1');

        $this->actingAs($owner)->post('/admin/area-pengiriman', ['city' => 'Kota Baru', 'district' => 'Kecamatan Baru', 'distance_km' => '7,5'])->assertRedirect();
        $this->assertDatabaseHas('areas', ['district' => 'Kecamatan Baru', 'distance_km' => 7.5]);

        $this->actingAs($owner)->post('/admin/area-pengiriman', ['city' => 'Kota Baru', 'district' => 'Kecamatan Baru', 'distance_km' => 9])
            ->assertSessionHasErrors('district');

        $used = Customer::first()->area;
        $this->actingAs($owner)->delete('/admin/area-pengiriman/'.$used->id)->assertSessionHasErrors('area');
        $this->assertDatabaseHas('areas', ['id' => $used->id]);

        $free = Area::where('district', 'Kecamatan Baru')->first();
        $this->actingAs($owner)->delete('/admin/area-pengiriman/'.$free->id)->assertRedirect();
        $this->assertDatabaseMissing('areas', ['id' => $free->id]);
    }

    public function test_pesanan_wa_staf_memakai_minimal_area_pelanggan(): void
    {
        $staf = User::where('role', 'staf')->first();
        $customer = Customer::where('area_id', Area::where('district', 'Kecamatan Jauh 1')->value('id'))->first()
            ?? tap(Customer::first(), fn ($c) => $c->update(['area_id' => Area::where('district', 'Kecamatan Jauh 1')->value('id')]));

        $this->actingAs($staf)->post('/admin/pesanan', [
            'customer_id' => $customer->id, 'delivery_date' => Order::deliveryDates()[0], 'qty' => [$this->selada->id => 20],
        ])->assertSessionHasErrors('qty');

        $this->actingAs($staf)->post('/admin/pesanan', [
            'customer_id' => $customer->id, 'delivery_date' => Order::deliveryDates()[0], 'qty' => [$this->selada->id => 50],
            'proof' => \Illuminate\Http\UploadedFile::fake()->image('bukti.jpg'),
        ])->assertRedirect();
    }

    public function test_pesanan_wa_ditolak_jika_pelanggan_belum_punya_area(): void
    {
        $staf = User::where('role', 'staf')->first();
        $customer = Customer::first();
        $customer->update(['area_id' => null]);

        $this->actingAs($staf)->post('/admin/pesanan', [
            'customer_id' => $customer->id, 'delivery_date' => Order::deliveryDates()[0], 'qty' => [$this->selada->id => 20],
        ])->assertSessionHasErrors(['customer_id' => "Kota/kecamatan {$customer->name} belum diisi. Lengkapi dulu di menu Pelanggan."]);
    }

    public function test_form_pelanggan_wajib_area(): void
    {
        $staf = User::where('role', 'staf')->first();
        $this->actingAs($staf)->post('/admin/pelanggan', [
            'name' => 'Pelanggan Baru', 'type' => 'Resto', 'whatsapp' => '081277770001', 'address' => 'Jl. Baru No. 1',
        ])->assertSessionHasErrors(['area_id' => 'Pilih kota dan kecamatan pelanggan.']);
    }

    public function test_harga_sama_untuk_semua_jenis_pelanggan_dan_jenis_lama_tidak_berubah(): void
    {
        $areaId = Area::where('district', 'Kecamatan Dekat 2')->value('id');
        foreach (Customer::TYPES as $i => $type) {
            $wa = '0812999900'.$i.'1';
            Customer::create(['name' => "Pembeli $type", 'type' => $type, 'whatsapp' => $wa, 'address' => 'Jl. Lama No. 1']);

            $this->post('/pesan', [
                'name' => "Pembeli $type", 'whatsapp' => $wa, 'area_id' => $areaId,
                'landmark' => 'Dekat warung', 'delivery_date' => Order::deliveryDates()[0],
                'qty' => [$this->selada->id => 10],
            ])->assertRedirect(route('pay.create'));
            $this->post('/bayar', ['proof' => \Illuminate\Http\UploadedFile::fake()->image('bukti.jpg')])->assertRedirect();

            $this->assertSame($type, Customer::where('whatsapp', $wa)->value('type'));
        }
        $this->assertSame(4, Order::where('total', 250000)->whereHas('customer', fn ($q) => $q->where('name', 'like', 'Pembeli %'))->count());
    }

    public function test_form_pembeli_tidak_menanyakan_jenis_dan_alamat_dibentuk_dari_pilihan(): void
    {
        $this->order('Kecamatan Dekat 2', [$this->selada->id => 10], 'Pagar biru dekat masjid')->assertRedirect();

        $customer = Customer::where('whatsapp', '081299990001')->first();
        $this->assertSame('Lainnya', $customer->type);
        $this->assertSame('Pagar biru dekat masjid, Kecamatan Dekat 2, Kota Contoh A', $customer->address);
        $this->assertSame(Area::where('district', 'Kecamatan Dekat 2')->value('id'), $customer->area_id);
    }

    public function test_patokan_wajib_diisi(): void
    {
        $this->order('Kecamatan Dekat 2', [$this->selada->id => 10], '')
            ->assertSessionHasErrors('landmark');
    }

    public function test_halaman_katalog_alur_klik_sayur_dan_tombol_jumlah_di_langkah_3(): void
    {
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('product-pick-input', $html);
        $this->assertStringContainsString('name="landmark"', $html);
        // tombol + dan - ada di bagian jumlah (satu pasang per sayur), tidak ada di kartu katalog
        $this->assertSame(2 * \App\Models\Product::where('is_active', true)->count(), substr_count($html, 'data-qty-step="'));
        $this->assertStringNotContainsString('data-step=', $html);
        // batas stok pada tiap kolom jumlah harus valid, karena skrip memakainya untuk mengisi minimal otomatis
        $this->assertSame(\App\Models\Product::where('is_active', true)->count(), preg_match_all('/id="qty-\d+"[^>]*?\smax="\d+(\.\d+)?"/s', $html));
        $this->assertStringNotContainsString('name="type"', $html);
        $this->assertStringNotContainsString('Gulir ke bawah', $html);
    }
}
