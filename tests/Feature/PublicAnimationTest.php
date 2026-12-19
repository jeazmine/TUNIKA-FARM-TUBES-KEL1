<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Animasi halaman pembeli tidak boleh membuat konten hilang saat JS mati atau saat ada error. */
class PublicAnimationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_konten_tidak_disembunyikan_dari_html_statis(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        // kelas js-anim hanya boleh dipasang oleh skrip di <head>, bukan ditulis langsung di <html>
        $this->assertStringNotContainsString('class="js-anim"', $html);
        $this->assertStringContainsString("d.classList.add('js-anim')", $html);
        // jika animasi.js gagal, kelas dilepas lagi supaya konten muncul
        $this->assertStringContainsString("d.classList.remove('js-anim')", $html);
        $this->assertStringContainsString('js/animasi.js', $html);
        $this->assertFileExists(public_path('js/animasi.js'));
    }

    public function test_hero_punya_urutan_muncul_dan_form_punya_scroll_reveal(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        // navbar (0) sampai sorotan produk (6)
        foreach (range(0, 6) as $i) {
            $this->assertStringContainsString('data-load style="--i:'.$i.'"', $html);
        }
        // judul, paragraf, judul langkah, 2 kartu sayur, kartu form
        $this->assertGreaterThanOrEqual(6, substr_count($html, 'data-reveal data-reveal-delay='));
        // kartu sayur berjeda 80ms
        $this->assertStringContainsString('data-reveal-delay="80"', $html);
    }

    public function test_bagian_form_tanpa_animasi_saat_ada_error_validasi(): void
    {
        $html = $this->followingRedirects()->from('/')->post('/pesan', [])->assertOk()->getContent();

        $this->assertStringContainsString('Pesanan belum terkirim', $html);
        $pesan = substr($html, strpos($html, 'id="pesan"'));
        $this->assertStringNotContainsString('data-reveal', $pesan);
        // hero tetap beranimasi saat dibuka
        $this->assertStringContainsString('data-load', $html);
    }

    public function test_halaman_lain_tidak_ikut_beranimasi(): void
    {
        $html = $this->actingAs(\App\Models\Customer::first(), 'customer')->get('/pesanan-saya')->assertOk()->getContent();

        $this->assertStringNotContainsString('data-load', $html);
        $this->assertStringNotContainsString('data-reveal', $html);
    }
}
