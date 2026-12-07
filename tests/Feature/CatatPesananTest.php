<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatatPesananTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_pemilik_dan_staf_bisa_membuka_form_catat_pesanan(): void
    {
        // Satu pelanggan tanpa area, supaya kedua cabang label pelanggan ikut dirender.
        Customer::first()->update(['area_id' => null]);

        foreach (['pemilik', 'staf'] as $role) {
            $this->actingAs(User::where('role', $role)->first())->get('/admin/pesanan/baru')
                ->assertOk()->assertSee('area belum diisi')->assertSee(' km');
        }
    }
}
