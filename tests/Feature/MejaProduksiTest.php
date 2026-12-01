<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductionTable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Status meja dihitung dari tanggal mulai tanam. */
class MejaProduksiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function meja(?int $age): ProductionTable
    {
        $t = ProductionTable::query()->empty()->first() ?? ProductionTable::first();
        $t->forceFill([
            'product_id' => $age === null ? null : Product::first()->id,
            'planted_at' => $age === null ? null : today()->subDays($age),
        ])->save();

        return $t->fresh();
    }

    public function test_status_dihitung_dari_umur(): void
    {
        $this->assertSame('kosong', $this->meja(null)->status);
        $this->assertSame('tanam', $this->meja(0)->status);
        $this->assertSame('tanam', $this->meja(44)->status);
        $this->assertSame('siap_panen', $this->meja(45)->status);
        $this->assertSame('siap_panen', $this->meja(60)->status);
        $this->assertSame(45, ProductionTable::UMUR_PANEN_HARI);
        $this->assertSame(30, ProductionTable::ESTIMASI_KG_PER_MEJA);
    }

    public function test_ukuran_tanaman_dan_perkiraan_panen(): void
    {
        $this->assertSame(0.0, (float) $this->meja(null)->plantScale());
        $this->assertEqualsWithDelta(0.22, $this->meja(0)->plantScale(), 0.001);
        $this->assertEqualsWithDelta(0.22 + 0.7 * (30 / 45), $this->meja(30)->plantScale(), 0.001);
        $this->assertEquals(1.08, $this->meja(45)->plantScale());
        $m = $this->meja(10);
        $this->assertSame(today()->addDays(35)->toDateString(), $m->harvestDate()->toDateString());
    }

    public function test_seeder_meja_5_siap_6_tanam_3_kosong_tanpa_kata_semai(): void
    {
        $this->assertSame(14, ProductionTable::count());
        $statuses = ProductionTable::all()->countBy('status');
        $this->assertSame(5, $statuses['siap_panen']);
        $this->assertSame(6, $statuses['tanam']);
        $this->assertSame(3, $statuses['kosong']);
        $this->assertSame(['kosong', 'tanam', 'siap_panen'], array_keys(ProductionTable::STATUSES));
    }

    public function test_form_ubah_hanya_menerima_kosong_dan_tanam(): void
    {
        $staf = User::where('role', 'staf')->first();
        $t = $this->meja(null);

        $this->actingAs($staf)->put(route('tables.update', $t), ['status' => 'siap_panen', 'product_id' => Product::first()->id, 'planted_at' => today()->toDateString()])
            ->assertSessionHasErrors('status');
        $this->actingAs($staf)->put(route('tables.update', $t), ['status' => 'tanam', 'product_id' => Product::first()->id, 'planted_at' => today()->addDay()->toDateString()])
            ->assertSessionHasErrors('planted_at');
        $this->actingAs($staf)->put(route('tables.update', $t), ['status' => 'tanam', 'product_id' => Product::first()->id])
            ->assertSessionHasErrors('planted_at');
        $this->actingAs($staf)->put(route('tables.update', $t), ['status' => 'tanam', 'product_id' => Product::first()->id, 'planted_at' => today()->subDays(50)->toDateString()])
            ->assertRedirect();
        $this->assertSame('siap_panen', $t->fresh()->status);
    }

    public function test_dashboard_dan_stok_memakai_meja_siap_panen_dari_umur(): void
    {
        $owner = User::where('role', 'pemilik')->first();
        $staf = User::where('role', 'staf')->first();
        $this->actingAs($staf)->get(route('dashboard'))->assertOk()->assertSee('5 / 14')->assertSee('150 kg');
        $this->actingAs($owner)->get(route('dashboard'))->assertOk();
        $this->actingAs($owner)->get(route('reports.index'))->assertOk();
        $this->assertSame(150.0, (float) Product::all()->sum(fn ($p) => $p->estimatedFromTables()));
    }

    public function test_mulai_tanam_cepat_memakai_tanggal_hari_ini_untuk_staf_dan_pemilik(): void
    {
        foreach (['staf', 'pemilik'] as $role) {
            $user = User::where('role', $role)->first();
            $t = $this->meja(null);

            $this->actingAs($user)->post(route('tables.plant', $t), [])->assertSessionHasErrors('product_id');
            $this->actingAs($user)->post(route('tables.plant', $t), ['product_id' => Product::first()->id])
                ->assertRedirect(route('tables.index'))->assertSessionHas('baru_ditanam', $t->id);

            $t->refresh();
            $this->assertSame(today()->toDateString(), $t->planted_at->toDateString());
            $this->assertSame('tanam', $t->status);

            // meja yang sudah ditanami tidak bisa ditimpa lewat tombol cepat
            $this->actingAs($user)->post(route('tables.plant', $t), ['product_id' => Product::first()->id])->assertSessionHasErrors('product_id');
        }
    }

    public function test_gambar_meja_punya_24_tanaman_sesuai_sayur_dan_umur(): void
    {
        $selada = Product::where('name', 'like', 'Selada%')->first();
        $pakcoy = Product::where('name', 'Pakcoy')->first();
        $t = $this->meja(20);
        $t->update(['product_id' => $selada->id]);

        $html = \Illuminate\Support\Facades\Blade::render('<x-meja-hidroponik :meja="$m" />', ['m' => $t->fresh()]);
        $this->assertSame(24, substr_count($html, 'class="plant"'));
        $this->assertSame(24, preg_match_all('/data-urut="\d+"/', $html));
        $this->assertStringContainsString('viewBox="0 0 300 175"', $html);
        $this->assertStringContainsString('--s: '.round(0.22 + 0.7 * 20 / 45, 3), $html);
        $this->assertStringContainsString('<circle', $html);
        $this->assertStringNotContainsString('meja-siap', $html);

        $t->update(['product_id' => $pakcoy->id, 'planted_at' => today()->subDays(46)]);
        $html = \Illuminate\Support\Facades\Blade::render('<x-meja-hidroponik :meja="$m" />', ['m' => $t->fresh()]);
        $this->assertStringContainsString('meja-siap', $html);
        $this->assertStringContainsString('--s: 1.08', $html);
        $this->assertStringNotContainsString('<circle', $html);

        $kosong = $this->meja(null);
        $this->assertStringNotContainsString('class="plant"', \Illuminate\Support\Facades\Blade::render('<x-meja-hidroponik :meja="$m" />', ['m' => $kosong]));
    }

    public function test_halaman_meja_urut_siap_tanam_kosong_dan_tanpa_semai(): void
    {
        $staf = User::where('role', 'staf')->first();
        $html = $this->actingAs($staf)->get(route('tables.index'))->assertOk()
            ->assertSee('Mulai tanam')->assertSee('Estimasi ± ')->assertSee('perkiraan panen')
            ->assertSee('Estimasi stok = jumlah meja siap panen × rata-rata 30 kg')->getContent();

        $this->assertStringNotContainsStringIgnoringCase('semai', $html);
        preg_match_all('/data-state="(\w+)"/', $html, $m);
        $this->assertSame(array_merge(array_fill(0, 5, 'siap_panen'), array_fill(0, 6, 'tanam'), array_fill(0, 3, 'kosong')), $m[1]);
        $this->assertSame(14, substr_count($html, 'class="meja-svg'));
        $this->assertSame(11, substr_count($html, '>Panen</a>')); // blok Panen ikut dirender di kartu tanam, disembunyikan CSS sampai umur 45 hari
        $this->assertSame(3, substr_count($html, '>Mulai tanam</button>'));

        // tanam: yang paling dekat panen di atas (umur terbesar lebih dulu)
        preg_match_all('/data-state="tanam" data-id="\d+" data-age="(\d+)"/', $html, $ages);
        $sorted = $ages[1];
        rsort($sorted, SORT_NUMERIC);
        $this->assertSame($sorted, $ages[1]);
    }

    public function test_animasi_tanam_dan_panen_hanya_di_meja_yang_baru_berubah(): void
    {
        foreach (['staf', 'pemilik'] as $role) {
            $user = User::where('role', $role)->first();
            $t = $this->meja(null);

            $this->actingAs($user)->post(route('tables.plant', $t), ['product_id' => Product::first()->id]);
            $html = $this->actingAs($user)->get(route('tables.index'))->getContent();
            $this->assertSame(1, substr_count($html, 'meja-anim-tanam'));

            // setelah dimuat ulang tanpa flash, animasi hilang
            $this->assertStringNotContainsString('meja-anim-tanam', $this->actingAs($user)->get(route('tables.index'))->getContent());

            // panen meja siap panen
            $ready = ProductionTable::ready()->first();
            $stock = Product::find($ready->product_id)->stock_kg;
            $this->actingAs($user)->post(route('harvests.store'), ['production_table_id' => $ready->id, 'harvested_at' => today()->toDateString(), 'weight_kg' => 28.5])
                ->assertRedirect(route('tables.index'))->assertSessionHas('baru_dipanen', $ready->id);
            $this->assertEquals($stock + 28.5, Product::find($ready->product_id)->stock_kg);
            $this->assertSame('kosong', $ready->fresh()->status);

            $html = $this->actingAs($user)->get(route('tables.index'))->getContent();
            $this->assertSame(1, substr_count($html, 'meja-anim-panen'));
            $this->assertSame(24, substr_count($html, 'class="plant"') - 24 * ProductionTable::query()->whereNotNull('product_id')->count());
            $this->assertStringNotContainsString('meja-anim-panen', $this->actingAs($user)->get(route('tables.index'))->getContent());
        }
    }

    public function test_slider_simulasi_hanya_tampil_di_lingkungan_local(): void
    {
        $staf = User::where('role', 'staf')->first();

        $this->app['env'] = 'production';
        $this->actingAs($staf)->get(route('tables.index'))->assertOk()->assertDontSee('Simulasi waktu')->assertDontSee('simDays');

        $this->app['env'] = 'local';
        $html = $this->actingAs($staf)->get(route('tables.index'))->assertOk()->assertSee('Simulasi waktu: maju')->getContent();
        $this->assertStringContainsString('max="45"', $html);
        // umur awal tiap meja ada di atribut data-age supaya JS bisa menghitung ulang
        $this->assertSame(11, preg_match_all('/data-age="\d+"/', $html));
    }
}
