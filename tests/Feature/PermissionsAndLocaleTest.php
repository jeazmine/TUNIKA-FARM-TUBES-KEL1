<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Hak akses staf, zona waktu, dan teks pagination Bahasa Indonesia. */
class PermissionsAndLocaleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_staf_bisa_lihat_dan_tambah_pengeluaran_tanpa_tombol_ubah_hapus(): void
    {
        $staf = User::where('role', 'staf')->first();

        $this->actingAs($staf)->get('/admin/pengeluaran')->assertOk()
            ->assertDontSee('>Ubah<', false)->assertDontSee('>Hapus<', false);

        $this->actingAs($staf)->post('/admin/pengeluaran', [
            'spent_at' => today()->toDateString(), 'category' => Expense::CATEGORIES[0],
            'description' => 'Bensin uji', 'amount' => '50000',
        ])->assertRedirect();
        $this->assertDatabaseHas('expenses', ['description' => 'Bensin uji']);
    }

    public function test_staf_tidak_bisa_ubah_atau_hapus_pengeluaran(): void
    {
        $staf = User::where('role', 'staf')->first();
        $expense = Expense::first();

        $this->actingAs($staf)->get("/admin/pengeluaran/{$expense->id}/ubah")->assertForbidden();
        $this->actingAs($staf)->put("/admin/pengeluaran/{$expense->id}", [])->assertForbidden();
        $this->actingAs($staf)->delete("/admin/pengeluaran/{$expense->id}")->assertForbidden();
        $this->assertDatabaseHas('expenses', ['id' => $expense->id]);
    }

    public function test_pemilik_tetap_bisa_ubah_dan_hapus_pengeluaran(): void
    {
        $owner = User::where('role', 'pemilik')->first();
        $expense = Expense::first();

        $this->actingAs($owner)->get('/admin/pengeluaran')->assertOk()->assertSee('>Ubah<', false)->assertSee('>Hapus<', false);
        $this->actingAs($owner)->get("/admin/pengeluaran/{$expense->id}/ubah")->assertOk();
        $this->actingAs($owner)->delete("/admin/pengeluaran/{$expense->id}")->assertRedirect();
        $this->assertDatabaseMissing('expenses', ['id' => $expense->id]);
    }

    public function test_staf_tidak_bisa_hapus_pelanggan_tapi_pemilik_bisa(): void
    {
        $staf = User::where('role', 'staf')->first();
        $owner = User::where('role', 'pemilik')->first();
        $customer = Customer::create(['name' => 'Tanpa Pesanan', 'type' => 'Resto', 'whatsapp' => '081200000099', 'address' => 'Jl. Kosong No. 1']);

        $this->actingAs($staf)->get('/admin/pelanggan')->assertOk()->assertDontSee('>Hapus<', false);
        $this->actingAs($staf)->delete("/admin/pelanggan/{$customer->id}")->assertForbidden();
        $this->assertDatabaseHas('customers', ['id' => $customer->id]);

        $this->actingAs($owner)->get('/admin/pelanggan')->assertOk()->assertSee('>Hapus<', false);
        $this->actingAs($owner)->delete("/admin/pelanggan/{$customer->id}")->assertRedirect();
        $this->assertDatabaseMissing('customers', ['id' => $customer->id]);
    }

    public function test_zona_waktu_aplikasi_jakarta(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
        $this->assertSame('+07:00', now()->format('P'));
    }

    public function test_pagination_berbahasa_indonesia(): void
    {
        $owner = User::where('role', 'pemilik')->first();

        $html = $this->actingAs($owner)->get('/admin/pesanan?status=semua')->assertOk()->getContent();
        $this->assertStringContainsString('Menampilkan', $html);
        $this->assertStringContainsString('hasil', $html);
        $this->assertStringNotContainsString('Showing', $html);
        $this->assertStringNotContainsString('pagination.', $html);
    }
}
