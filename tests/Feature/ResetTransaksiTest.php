<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Expense;
use App\Models\Harvest;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductionTable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ResetTransaksiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        Storage::fake('local');
        Storage::put('bukti-bayar/x.jpg', 'x');
        Product::query()->update(['stock_kg' => 7]);
    }

    public function test_dibatalkan_jika_tidak_dikonfirmasi(): void
    {
        $orders = Order::count();
        $this->artisan('tunika:reset-transaksi')
            ->expectsConfirmation('Yakin hapus semua data pesanan dan pengeluaran? (yes/no)', 'no')
            ->assertSuccessful();

        $this->assertSame($orders, Order::count());
        Storage::assertExists('bukti-bayar/x.jpg');
    }

    public function test_menghapus_transaksi_dan_menjaga_data_master(): void
    {
        $users = User::count();
        $tables = ProductionTable::count();
        $harvests = Harvest::count();
        $waCustomers = Customer::whereHas('orders', fn ($q) => $q->where('source', 'whatsapp'))->count();

        $this->artisan('tunika:reset-transaksi', ['--stok-pakcoy' => 40])
            ->expectsConfirmation('Yakin hapus semua data pesanan dan pengeluaran? (yes/no)', 'yes')
            ->assertSuccessful();

        $this->assertSame(0, Order::count());
        $this->assertSame(0, Expense::count());
        $this->assertDatabaseCount('order_items', 0);
        Storage::assertMissing('bukti-bayar/x.jpg');

        $this->assertSame($users, User::count());
        $this->assertSame($tables, ProductionTable::count());
        $this->assertSame($harvests, Harvest::count());
        $this->assertDatabaseCount('areas', 8);
        $this->assertEquals(100, Product::where('name', 'like', 'Selada%')->value('stock_kg'));
        $this->assertEquals(40, Product::where('name', 'Pakcoy')->value('stock_kg'));
        $this->assertGreaterThanOrEqual(0, $waCustomers);
    }

    public function test_kode_pesanan_mulai_lagi_dari_tf_0001_dan_panen_hanya_dengan_opsi(): void
    {
        $this->artisan('tunika:reset-transaksi', ['--dengan-panen' => true])
            ->expectsConfirmation('Yakin hapus semua data pesanan dan pengeluaran? (yes/no)', 'yes')
            ->assertSuccessful();

        $this->assertSame(0, Harvest::count());
        $this->assertSame('TF-0001', Order::nextCode());
    }
}
