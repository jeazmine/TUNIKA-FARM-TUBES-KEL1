<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Expense;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinancialReportsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $staff;

    private Customer $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::create(['name' => 'Pemilik', 'email' => 'owner@test.id', 'password' => 'rahasia123', 'role' => 'pemilik']);
        $this->staff = User::create(['name' => 'Staf', 'email' => 'staff@test.id', 'password' => 'rahasia123', 'role' => 'staf']);
        $this->customer = Customer::create([
            'name' => 'Pembeli Uji',
            'whatsapp' => '081200000001',
            'address' => 'Alamat uji',
            'password' => 'rahasia123',
        ]);
    }

    public function test_laporan_keuangan_memisahkan_total_dan_rincian_pemasukan_pengeluaran(): void
    {
        $this->order('TF-1001', 'lunas', 'diproses', '2026-12-10', 60000, 10000);
        $this->order('TF-1002', 'lunas', 'dibatalkan', '2026-12-11', 40000, 0);
        Expense::create([
            'spent_at' => '2026-12-12',
            'category' => 'Nutrisi',
            'description' => 'Pembelian nutrisi',
            'amount' => 15000,
        ]);
        Expense::create([
            'spent_at' => '2026-11-30',
            'category' => 'Transportasi',
            'description' => 'Di luar periode',
            'amount' => 9000,
        ]);

        $response = $this->actingAs($this->owner)->get(route('reports.index', [
            'dari' => '2026-12-01',
            'sampai' => '2026-12-31',
        ]));

        $response->assertOk()
            ->assertViewHas('income', 60000)
            ->assertViewHas('expense', 15000)
            ->assertViewHas('profit', 45000)
            ->assertViewHas('incomeDetails', fn ($rows) => $rows->count() === 1)
            ->assertViewHas('expenseDetails', fn ($rows) => $rows->count() === 1)
            ->assertSee('Rincian pemasukan')
            ->assertSee('Rincian pengeluaran')
            ->assertSee('TF-1001')
            ->assertDontSee('TF-1002');
    }

    public function test_laporan_penjualan_bulanan_memfilter_periode_dan_hanya_menghitung_pesanan_valid_satu_kali(): void
    {
        $this->order('TF-2001', 'lunas', 'diproses', '2026-11-05', 60000, 10000);
        $this->order('TF-2002', 'lunas', 'selesai', '2026-11-05', 30000, 0);
        $this->order('TF-2003', 'lunas', 'ditolak', '2026-11-08', 50000, 0);
        $this->order('TF-2004', 'belum', 'diproses', '2026-11-10', 20000, 0);
        $this->order('TF-2005', 'lunas', 'diproses', '2026-12-01', 70000, 0);

        $response = $this->actingAs($this->owner)->get(route('reports.sales-monthly', [
            'bulan' => 11,
            'tahun' => 2026,
        ]));

        $response->assertOk()
            ->assertViewHas('transactionCount', 2)
            ->assertViewHas('revenue', 90000)
            ->assertViewHas('orders', fn ($orders) => $orders->count() === 2)
            ->assertViewHas('daily', fn ($daily) => $daily->count() === 1
                && $daily->first()['count'] === 2
                && $daily->first()['total'] === 90000)
            ->assertSee('TF-2001')
            ->assertSee('TF-2002')
            ->assertDontSee('TF-2003')
            ->assertDontSee('TF-2004')
            ->assertDontSee('TF-2005');
    }

    public function test_laporan_penjualan_bulanan_dibatasi_ke_pemilik(): void
    {
        $this->actingAs($this->staff)
            ->get(route('reports.sales-monthly'))
            ->assertForbidden();
    }

    private function order(string $code, string $paymentStatus, string $status, string $paidAt, int $total, int $shippingFee): Order
    {
        return Order::create([
            'code' => $code,
            'customer_id' => $this->customer->id,
            'delivery_date' => $paidAt,
            'status' => $status,
            'payment_status' => $paymentStatus,
            'paid_at' => $paidAt,
            'source' => 'website',
            'subtotal' => $total - $shippingFee,
            'shipping_fee' => $shippingFee,
            'total' => $total,
        ]);
    }
}
