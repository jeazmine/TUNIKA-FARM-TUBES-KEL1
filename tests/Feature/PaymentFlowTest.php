<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Alur wajib bayar dulu: pesanan baru tersimpan setelah bukti transfer diunggah. */
class PaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    private Product $selada;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
        config(['payment.account_number' => '1234567890', 'payment.bank_name' => 'Bank Uji', 'payment.account_holder' => 'Tunika Farm']);
        $this->selada = Product::where('name', 'Selada Keriting Hijau')->first();
        $this->selada->update(['stock_kg' => 100]);
    }

    /** Isi form pesan (belum membayar). */
    private function fillForm(int $kg = 10)
    {
        return $this->post('/pesan', [
            'name' => 'Warung Uji', 'whatsapp' => '081299990001',
            'area_id' => Area::where('district', 'Kecamatan Dekat 2')->value('id'), 'landmark' => 'Jl. Percobaan No. 1',
            'delivery_date' => Order::deliveryDates()[0], 'qty' => [$this->selada->id => $kg],
        ]);
    }

    private function upload(?UploadedFile $file = null)
    {
        return $this->post('/bayar', ['proof' => $file ?? UploadedFile::fake()->image('bukti.jpg')]);
    }

    private function placeOrder(int $kg = 10): Order
    {
        $this->fillForm($kg)->assertRedirect(route('pay.create'));
        $this->upload()->assertRedirect();

        return Order::latest('id')->first();
    }

    private function staf(): User
    {
        return User::where('role', 'staf')->first();
    }

    public function test_pesan_tanpa_unggah_bukti_tidak_muncul_di_data_staf(): void
    {
        $before = Order::count();
        $this->fillForm()->assertRedirect(route('pay.create'));

        $this->assertSame($before, Order::count());
        $this->assertDatabaseMissing('customers', ['whatsapp' => '081299990001']);
        $this->assertEquals(100, $this->selada->fresh()->stock_kg);
        $this->actingAs($this->staf())->get(route('orders.index', ['status' => 'semua', 'q' => 'Warung Uji']))->assertSee('Tidak ada pesanan yang cocok');

        $this->get(route('pay.create'))->assertOk()->assertSee('1234567890')->assertSee('Rp 250.000');
    }

    public function test_unggah_bukti_menyimpan_pesanan_menahan_stok_dan_tampil_di_staf(): void
    {
        $order = $this->placeOrder();

        $this->assertSame('menunggu_verifikasi', $order->status);
        $this->assertSame('belum', $order->payment_status);
        $this->assertEquals(90, $this->selada->fresh()->stock_kg);
        Storage::disk('local')->assertExists($order->payment_proof);
        $this->get(route('pay.show', $order->code))->assertOk()->assertSee($order->code);

        $this->actingAs($this->staf())->get(route('orders.index', ['status' => 'semua', 'q' => $order->code]))
            ->assertSee($order->code)->assertSee('Menunggu verifikasi')->assertSee('Verifikasi');
        $this->actingAs($this->staf())->get(route('orders.show', $order))->assertOk()->assertSee('Pembayaran benar')->assertSee('Tolak bukti');
        $this->actingAs($this->staf())->get(route('orders.proof', $order))->assertOk();
    }

    public function test_pembayaran_benar_diproses_lunas_masuk_laporan_lalu_kirim_dan_selesai(): void
    {
        $order = $this->placeOrder();
        $staf = $this->staf();

        $this->actingAs($staf)->patch(route('orders.payment.verify', $order))->assertRedirect();
        $order->refresh();
        $this->assertSame('diproses', $order->status);
        $this->assertSame('lunas', $order->payment_status);
        $this->assertSame(today()->toDateString(), $order->paid_at->toDateString());

        $owner = User::where('role', 'pemilik')->first();
        $this->actingAs($owner)->get(route('reports.index'))->assertOk()->assertSee($order->code);

        $this->actingAs($staf)->patch(route('orders.status', $order), ['status' => 'dikirim'])->assertRedirect();
        $this->actingAs($staf)->patch(route('orders.status', $order), ['status' => 'selesai'])->assertRedirect();
        $this->assertSame('selesai', $order->fresh()->status);
        $this->assertEquals(90, $this->selada->fresh()->stock_kg);
    }

    public function test_tolak_bukti_mengembalikan_stok_dan_alasan_tampil_di_cek_pesanan(): void
    {
        $order = $this->placeOrder();
        $staf = $this->staf();

        $this->actingAs($staf)->patch(route('orders.payment.reject', $order), ['reason' => ''])->assertSessionHasErrors('reason');
        $this->actingAs($staf)->patch(route('orders.payment.reject', $order), ['reason' => 'Nominal kurang Rp 10.000'])->assertRedirect();

        $this->assertSame('ditolak', $order->fresh()->status);
        $this->assertEquals(100, $this->selada->fresh()->stock_kg);

        auth()->logout();
        $this->actingAs($order->customer, 'customer')->get(route('order.status', $order->track_token))
            ->assertOk()->assertSee('Nominal kurang Rp 10.000')->assertSee('Ditolak');
    }

    public function test_pesanan_diproses_bisa_dibatalkan_dengan_alasan_dan_stok_kembali(): void
    {
        $order = $this->placeOrder();
        $staf = $this->staf();
        $this->actingAs($staf)->patch(route('orders.payment.verify', $order));

        $this->actingAs($staf)->patch(route('orders.cancel', $order), ['reason' => ''])->assertSessionHasErrors('reason');
        $this->actingAs($staf)->patch(route('orders.cancel', $order), ['reason' => 'Pembeli minta batal'])->assertRedirect();

        $this->assertSame('dibatalkan', $order->fresh()->status);
        $this->assertEquals(100, $this->selada->fresh()->stock_kg);
        // pesanan batal tidak dihitung sebagai pemasukan
        $this->assertSame(0, Order::paid()->where('id', $order->id)->count());
    }

    public function test_tidak_bisa_verifikasi_dua_kali_atau_batalkan_pesanan_menunggu(): void
    {
        $order = $this->placeOrder();
        $staf = $this->staf();

        $this->actingAs($staf)->patch(route('orders.cancel', $order), ['reason' => 'Coba batalkan'])->assertSessionHasErrors('status');
        $this->actingAs($staf)->patch(route('orders.payment.verify', $order));
        $this->actingAs($staf)->patch(route('orders.payment.verify', $order))->assertSessionHasErrors('status');
    }

    public function test_stok_dicek_ulang_saat_bukti_diunggah(): void
    {
        $this->fillForm(10)->assertRedirect(route('pay.create'));
        $this->selada->update(['stock_kg' => 4]);

        $this->upload()->assertSessionHasErrors('qty.'.$this->selada->id);
        $this->assertSame(0, Order::where('source', 'website')->whereHas('customer', fn ($q) => $q->where('whatsapp', '081299990001'))->count());
        $this->assertEquals(4, $this->selada->fresh()->stock_kg);
    }

    public function test_bukti_harus_jpg_png_pdf_maksimal_2_mb(): void
    {
        $this->fillForm()->assertRedirect();

        $this->upload(UploadedFile::fake()->create('x.exe', 10))->assertSessionHasErrors('proof');
        $this->upload(UploadedFile::fake()->image('besar.jpg')->size(2100))->assertSessionHasErrors('proof');
        $this->post('/bayar', [])->assertSessionHasErrors('proof');
        $this->assertSame(0, Order::where('source', 'website')->whereHas('customer', fn ($q) => $q->where('whatsapp', '081299990001'))->count());

        $this->upload(UploadedFile::fake()->create('bukti.pdf', 100, 'application/pdf'))->assertRedirect();
    }

    public function test_halaman_bayar_tanpa_pesanan_kembali_ke_katalog(): void
    {
        $this->get(route('pay.create'))->assertRedirect(route('catalog'));
        $this->get(route('pay.show', Order::first()->code))->assertNotFound();
    }

    public function test_catat_pesanan_wa_wajib_bukti_dan_langsung_diproses_lunas(): void
    {
        $staf = $this->staf();
        $customer = Customer::whereNotNull('area_id')->first();
        $customer->update(['area_id' => Area::where('district', 'Kecamatan Dekat 2')->value('id')]);
        $data = ['customer_id' => $customer->id, 'delivery_date' => Order::deliveryDates()[0], 'qty' => [$this->selada->id => 30]];

        $this->actingAs($staf)->post('/admin/pesanan', $data)->assertSessionHasErrors('proof');

        $this->actingAs($staf)->post('/admin/pesanan', $data + ['proof' => UploadedFile::fake()->image('bukti.png')])->assertRedirect();
        $order = Order::latest('id')->first();
        $this->assertSame('diproses', $order->status);
        $this->assertSame('lunas', $order->payment_status);
        $this->assertSame('whatsapp', $order->source);
        $this->assertEquals(70, $this->selada->fresh()->stock_kg);
    }

    public function test_bukti_hanya_bisa_dilihat_setelah_login(): void
    {
        $this->get(route('orders.proof', Order::first()))->assertRedirect(route('login'));
    }

    public function test_tampilan_staf_satu_tombol_utama_dan_kode_tidak_terpotong(): void
    {
        $order = $this->placeOrder();
        $html = $this->actingAs($this->staf())->get(route('orders.index', ['status' => 'semua', 'q' => $order->code]))->getContent();

        $this->assertStringContainsString('class="order-code"', $html);
        $this->assertStringContainsString('class="order-items"', $html);
        $this->assertStringNotContainsString('Tandai lunas', $html);
        $this->assertStringNotContainsString('>Konfirmasi<', $html);
        $this->assertSame(1, substr_count($html, '>Verifikasi</a>'));

        $dash = $this->actingAs($this->staf())->get(route('dashboard'))->assertOk()->getContent();
        $this->assertStringContainsString('Pesanan perlu diverifikasi', $dash);
        $this->assertStringNotContainsString('Bukti bayar perlu dicek', $dash);
    }

    public function test_struk_hanya_untuk_pembuat_pesanan_dan_memuat_rincian(): void
    {
        $order = $this->placeOrder();

        $this->get(route('pay.show', $order->code))->assertOk()
            ->assertSee('id="struk"', false)->assertSee('STRUK PESANAN')->assertSee($order->code)
            ->assertSee('0812****0001')->assertSee('Rp 250.000')->assertSee('Salin kode')->assertSee('Cetak pesanan')
            ->assertSee('Penting:')->assertSee(route('order.status', $order->track_token), false)
            ->assertDontSee('qrcode', false);

        // sesi lain (pembeli lain) tidak boleh membuka struk
        $this->flushSession();
        $this->get(route('pay.show', $order->code))->assertNotFound();
        $this->actingAs($order->customer, 'customer')->get(route('order.status', $order->track_token))->assertOk();
        $this->assertFileExists(public_path('js/html-to-image.min.js'));
    }

    public function test_stok_kembali_tepat_satu_kali_saat_ditolak_atau_dibatalkan(): void
    {
        $staf = $this->staf();

        // ditolak: 100 -> 90 -> 100, penolakan kedua tidak menambah lagi
        $a = $this->placeOrder();
        $this->assertEquals(90, $this->selada->fresh()->stock_kg);
        $this->actingAs($staf)->patch(route('orders.payment.reject', $a), ['reason' => 'Nominal kurang']);
        $this->assertEquals(100, $this->selada->fresh()->stock_kg);
        $this->actingAs($staf)->patch(route('orders.payment.reject', $a), ['reason' => 'Nominal kurang'])->assertSessionHasErrors('status');
        $this->actingAs($staf)->patch(route('orders.cancel', $a), ['reason' => 'Coba batalkan'])->assertSessionHasErrors('status');
        $this->assertEquals(100, $this->selada->fresh()->stock_kg);

        // dibatalkan setelah diproses: kembali satu kali, pembatalan kedua ditolak
        $this->flushSession();
        $b = $this->placeOrder();
        $this->actingAs($staf)->patch(route('orders.payment.verify', $b));
        $this->assertEquals(90, $this->selada->fresh()->stock_kg);
        $this->actingAs($staf)->patch(route('orders.cancel', $b), ['reason' => 'Pembeli minta batal']);
        $this->actingAs($staf)->patch(route('orders.cancel', $b), ['reason' => 'Pembeli minta batal'])->assertSessionHasErrors('status');
        $this->assertEquals(100, $this->selada->fresh()->stock_kg);
    }

    public function test_tombol_selesai_hanya_untuk_pesanan_dikirim(): void
    {
        $order = $this->placeOrder();
        $staf = $this->staf();
        $url = route('orders.show', $order);

        $this->actingAs($staf)->get($url)->assertDontSee('>Selesai</button>', false)->assertDontSee('>Kirim</button>', false);
        $this->actingAs($staf)->patch(route('orders.payment.verify', $order));
        $this->actingAs($staf)->get($url)->assertSee('>Kirim</button>', false)->assertDontSee('>Selesai</button>', false);
        $this->actingAs($staf)->patch(route('orders.status', $order), ['status' => 'selesai'])->assertSessionHasErrors('status');
        $this->actingAs($staf)->patch(route('orders.status', $order), ['status' => 'dikirim']);
        $this->actingAs($staf)->get($url)->assertSee('>Selesai</button>', false)->assertDontSee('>Kirim</button>', false);
    }

    public function test_kolom_isi_pesanan_disembunyikan_di_layar_sempit(): void
    {
        $order = $this->placeOrder();
        $html = $this->actingAs($this->staf())->get(route('orders.index', ['status' => 'semua', 'q' => $order->code]))->getContent();
        $this->assertStringContainsString('<th class="d-none d-lg-table-cell">Isi pesanan</th>', $html);
        $this->assertStringContainsString('<td class="d-none d-lg-table-cell"><div class="order-items"', $html);
    }
}
