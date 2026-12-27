<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KomplainTest extends TestCase
{
    use RefreshDatabase;

    private Customer $budi;
    private User $staf;
    private Product $selada;
    private Order $order;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake();
        $this->budi = Customer::create(['name' => 'Budi', 'whatsapp' => '081200000001', 'password' => 'rahasia123']);
        $this->staf = User::create(['name' => 'Staf', 'email' => 'staf@uji.id', 'password' => 'rahasia123', 'role' => 'staf']);
        $this->selada = Product::create(['name' => 'Selada', 'price_per_kg' => 25000, 'stock_kg' => 10, 'min_stock_kg' => 1]);
        $this->order = Order::create([
            'code' => 'TF-0001', 'customer_id' => $this->budi->id, 'delivery_date' => today(), 'status' => 'selesai',
            'payment_status' => 'lunas', 'source' => 'website', 'subtotal' => 100000, 'shipping_fee' => 10000, 'total' => 110000,
        ]);
        $this->order->items()->create(['product_id' => $this->selada->id, 'qty_kg' => 4, 'price_per_kg' => 25000, 'subtotal' => 100000]);
    }

    private function ajukan(array $override = [])
    {
        return $this->actingAs($this->budi, 'customer')->post(route('complaint.store', $this->order->track_token), $override + [
            'type' => 'rusak', 'order_item_id' => $this->order->items()->first()->id, 'qty_kg' => 2,
            'description' => 'Daunnya layu dan menghitam.', 'requested' => 'refund', 'refund_account' => 'BCA 123 a.n. Budi',
            'photo' => UploadedFile::fake()->create('layu.jpg', 100, 'image/jpeg'),
        ]);
    }

    public function test_alur_retur_sampai_uang_kembali(): void
    {
        $this->ajukan()->assertSessionHasNoErrors();
        $complaint = Complaint::sole();
        $this->actingAs($this->budi, 'customer')->get(route('order.status', $this->order->track_token))->assertOk()->assertSee('Menunggu ditinjau');

        $this->actingAs($this->staf, 'web');
        $this->get(route('complaints.index'))->assertOk()->assertSee('TF-0001');
        $this->get(route('complaints.show', $complaint))->assertOk();
        $this->patch(route('complaints.process', $complaint), ['resolution' => 'refund', 'refund_amount' => 60000])
            ->assertSessionHasErrors('refund_amount');
        $this->patch(route('complaints.process', $complaint), ['resolution' => 'refund', 'refund_amount' => 50000])
            ->assertSessionHasNoErrors();
        $this->patch(route('complaints.finish', $complaint))->assertSessionHasNoErrors();
        $this->patch(route('complaints.finish', $complaint))->assertSessionHasErrors('status');

        $this->assertSame('selesai', $complaint->fresh()->status);
        $this->assertSame(1, Expense::where('category', 'Refund komplain')->where('amount', 50000)->count());
    }

    public function test_kirim_ulang_mengurangi_stok(): void
    {
        $this->ajukan(['requested' => 'kirim_ulang']);
        $this->actingAs($this->staf, 'web')->patch(route('complaints.process', Complaint::sole()), [
            'resolution' => 'kirim_ulang', 'replacement_date' => today()->addDay()->toDateString(),
        ])->assertSessionHasNoErrors();

        $this->assertEquals(8, $this->selada->fresh()->stock_kg);
    }

    public function test_komplain_ditolak_boleh_diajukan_lagi(): void
    {
        $this->ajukan();
        $this->actingAs($this->staf, 'web')->patch(route('complaints.reject', Complaint::sole()), ['reason' => 'Foto tidak jelas'])
            ->assertSessionHasNoErrors();
        $this->ajukan()->assertSessionHasNoErrors();

        $this->assertSame(2, Complaint::count());
    }

    public function test_aturan_pengajuan(): void
    {
        $this->ajukan(['photo' => null])->assertSessionHasErrors('photo');
        $this->ajukan(['qty_kg' => 5])->assertSessionHasErrors('qty_kg');
        $this->ajukan();
        $this->ajukan()->assertSessionHasErrors('status');

        $this->assertSame(1, Complaint::count());
    }

    public function test_lewat_batas_waktu_ditolak(): void
    {
        $this->order->update(['delivery_date' => today()->subDays(10)]);
        $this->ajukan()->assertSessionHasErrors('status');
    }

    public function test_pembeli_lain_tidak_bisa_mengakses(): void
    {
        $this->ajukan();
        $lain = Customer::create(['name' => 'Sari', 'whatsapp' => '081200000002', 'password' => 'rahasia123']);
        $this->actingAs($lain, 'customer');

        $this->get(route('complaint.create', $this->order->track_token))->assertNotFound();
        $this->get(route('complaint.photo', Complaint::sole()))->assertNotFound();
    }
}
