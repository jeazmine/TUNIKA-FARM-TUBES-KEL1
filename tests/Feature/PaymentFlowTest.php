<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Pembayaran transfer langsung dari website. */
class PaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['payment.account_number' => '1234567890', 'payment.bank_name' => 'Bank Uji', 'payment.account_holder' => 'Tunika Farm']);
    }

    private function placeOrder(): Order
    {
        $this->post('/pesan', [
            'name' => 'Warung Uji', 'type' => 'Resto', 'whatsapp' => '081299990001',
            'area_id' => \App\Models\Area::where('district', 'Kecamatan Dekat 2')->value('id'), 'address' => 'Jl. Percobaan No. 1', 'delivery_date' => Order::deliveryDates()[0],
            'qty' => [Product::first()->id => 10],
        ])->assertRedirect();

        return Order::latest('id')->first();
    }

    public function test_pesanan_belum_dibayar_tampil_di_panel_dan_bisa_ditolak(): void
    {
        $order = $this->placeOrder();

        $this->get(route('pay.show', $order->code))->assertOk()->assertSee('Selesaikan pembayaran')->assertSee('1234567890');

        foreach (['staf', 'pemilik'] as $role) {
            $user = User::where('role', $role)->first();
            $this->actingAs($user)->get(route('orders.index', ['status' => 'semua', 'bayar' => 'belum', 'q' => $order->code]))
                ->assertOk()->assertSee('Menunggu pembayaran')->assertSee('Tandai lunas');
            $this->actingAs($user)->get(route('orders.show', $order))->assertOk()->assertSee('Belum dibayar');
        }

        $staf = User::where('role', 'staf')->first();
        $this->actingAs($staf)->get(route('dashboard'))->assertOk();
        $this->actingAs($staf)->patch(route('orders.status', $order), ['status' => 'ditolak'])->assertRedirect();
        $this->assertSame('ditolak', $order->fresh()->status);
    }

    public function test_pesanan_wa_dibayar_langsung_tetap_muncul_dan_bisa_ditandai_lunas(): void
    {
        $staf = User::where('role', 'staf')->first();
        $customer = \App\Models\Customer::first();
        $this->actingAs($staf)->post('/admin/pesanan', [
            'customer_id' => $customer->id, 'delivery_date' => Order::deliveryDates()[0],
            'qty' => [Product::first()->id => 30],
        ])->assertRedirect();
        $order = Order::latest('id')->first();

        $this->actingAs($staf)->get(route('orders.show', $order))->assertOk();
        $this->actingAs($staf)->patch(route('orders.payment.verify', $order))->assertRedirect();
        $this->assertSame('lunas', $order->fresh()->payment_status);
    }

    public function test_bukti_bayar_memunculkan_pesanan_dan_staf_bisa_membenarkan(): void
    {
        Storage::fake('local');
        $order = $this->placeOrder();

        $this->post(route('pay.proof', $order->code), ['proof' => UploadedFile::fake()->image('bukti.jpg')])
            ->assertRedirect(route('pay.show', $order->code));
        $order->refresh();
        $this->assertNotNull($order->payment_submitted_at);
        Storage::disk('local')->assertExists($order->payment_proof);

        $staf = User::where('role', 'staf')->first();
        $this->actingAs($staf)->get(route('orders.index', ['status' => 'semua', 'q' => $order->code]))->assertSee($order->code);
        $this->actingAs($staf)->get(route('orders.show', $order))->assertOk()->assertSee('Pembayaran perlu dicek');
        $this->actingAs($staf)->get(route('orders.proof', $order))->assertOk();
        $this->actingAs($staf)->patch(route('orders.payment.verify', $order))->assertRedirect();

        $this->assertSame('lunas', $order->fresh()->payment_status);
    }

    public function test_bukti_ditolak_mengembalikan_ke_menunggu_pembayaran(): void
    {
        Storage::fake('local');
        $order = $this->placeOrder();
        $this->post(route('pay.proof', $order->code), ['proof' => UploadedFile::fake()->image('bukti.png')]);

        $staf = User::where('role', 'staf')->first();
        $this->actingAs($staf)->patch(route('orders.payment.reject', $order), ['reason' => 'Nominal kurang'])->assertRedirect();

        $this->assertNull($order->fresh()->payment_submitted_at);
        $this->get(route('pay.show', $order->code))->assertSee('Nominal kurang');
    }

    public function test_bukti_harus_gambar_atau_pdf(): void
    {
        $order = $this->placeOrder();

        $this->post(route('pay.proof', $order->code), ['proof' => UploadedFile::fake()->create('x.exe', 10)])
            ->assertSessionHasErrors('proof');
    }

    public function test_halaman_bayar_tidak_bisa_dibuka_tanpa_sesi_pemesan(): void
    {
        $this->get(route('pay.show', Order::first()->code))->assertNotFound();
    }

    public function test_bukti_hanya_bisa_dilihat_setelah_login(): void
    {
        $this->get(route('orders.proof', Order::first()))->assertRedirect(route('login'));
    }
}
