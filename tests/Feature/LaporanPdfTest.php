<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanPdfTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_pemilik_bisa_download_pdf_laporan(): void
    {
        $response = $this->actingAs(User::where('role', 'pemilik')->first())->get(route('reports.pdf'));

        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_pdf_periode_tanpa_transaksi_tetap_bisa_diunduh(): void
    {
        $this->actingAs(User::where('role', 'pemilik')->first())
            ->get(route('reports.pdf', ['dari' => '2000-01-01', 'sampai' => '2000-01-31']))
            ->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_staf_tidak_bisa_download_pdf_laporan(): void
    {
        $this->actingAs(User::where('role', 'staf')->first())->get(route('reports.pdf'))->assertForbidden();
    }
}
