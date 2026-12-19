<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Halaman Pesanan Saya dan akses halaman status hanya untuk pemilik. */
class PesananSayaTest extends TestCase
{
    use RefreshDatabase;

    private function customer(string $wa): Customer
    {
        return Customer::create(['name' => 'Pelanggan '.$wa, 'whatsapp' => $wa, 'address' => 'Dekat masjid', 'password' => 'rahasia123']);
    }

    private function order(Customer $c, string $status = 'diproses'): Order
    {
        return Order::create([
            'code' => Order::nextCode(), 'customer_id' => $c->id, 'delivery_date' => today()->addDays(2),
            'status' => $status, 'payment_status' => 'belum', 'source' => 'website',
            'subtotal' => 100000, 'shipping_fee' => 10000, 'total' => 110000,
        ]);
    }

    public function test_tamu_diarahkan_ke_login_dan_kembali_setelah_login(): void
    {
        $this->get('/pesanan-saya')->assertRedirect(route('customer.login'));

        $c = $this->customer('081299990011');
        $this->post(route('customer.login.store'), ['whatsapp' => '081299990011', 'password' => 'rahasia123'])
            ->assertRedirect('/pesanan-saya');
    }

    public function test_daftar_hanya_berisi_pesanan_milik_sendiri_dan_bisa_difilter(): void
    {
        $a = $this->customer('081299990012');
        $b = $this->customer('081299990013');
        $mine = $this->order($a);
        $done = $this->order($a, 'selesai');
        $other = $this->order($b);

        $this->actingAs($a, 'customer')->get('/pesanan-saya')->assertOk()
            ->assertSee($mine->code)->assertSee($done->code)->assertDontSee($other->code);
        $this->actingAs($a, 'customer')->get('/pesanan-saya?status=selesai')->assertOk()
            ->assertSee($done->code)->assertDontSee($mine->code);
    }

    public function test_status_pesanan_tidak_bisa_dibuka_akun_lain_atau_tamu(): void
    {
        $a = $this->customer('081299990014');
        $b = $this->customer('081299990015');
        $order = $this->order($a);

        $this->get(route('order.status', $order->track_token))->assertNotFound();
        $this->actingAs($b, 'customer')->get(route('order.status', $order->track_token))->assertNotFound();
        $this->actingAs($a, 'customer')->get(route('order.status', $order->track_token))->assertOk()
            ->assertSee($order->code)->assertSee('Kembali ke Pesanan Saya');
    }
}
