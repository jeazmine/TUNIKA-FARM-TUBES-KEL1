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
        $t = ProductionTable::query()->where('product_id', Product::forType('selada')->id)->orderBy('number')->first();
        $t->forceFill([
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

    public function test_seeder_14_meja_selada_dan_6_meja_pakcoy(): void
    {
        $selada = ProductionTable::where('product_id', Product::forType('selada')->id)->get();
        $pakcoy = ProductionTable::where('product_id', Product::forType('pakcoy')->id)->get();
        $this->assertSame(range(1, 14), $selada->pluck('number')->sort()->values()->all());
        $this->assertSame(range(1, 6), $pakcoy->pluck('number')->sort()->values()->all());

        $s = $selada->countBy('status');
        $this->assertSame([5, 7, 2], [$s['siap_panen'], $s['tanam'], $s['kosong']]);
        $this->assertTrue($selada->where('status', 'siap_panen')->every(fn ($t) => $t->ageInDays() >= 46 && $t->ageInDays() <= 50));
        $p = $pakcoy->countBy('status');
        $this->assertSame([2, 4], [$p['tanam'], $p['kosong']]);
        $this->assertTrue($pakcoy->where('status', 'tanam')->every(fn ($t) => $t->ageInDays() >= 5 && $t->ageInDays() <= 20));

        // dijalankan ulang tidak menggandakan meja
        $this->seed(\Database\Seeders\ProductionTableSeeder::class);
        $this->assertSame(20, ProductionTable::count());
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
        $this->actingAs($staf)->get(route('dashboard'))->assertOk()->assertSee('5 / 20')->assertSee('Selada 5 siap panen · Pakcoy 0 siap panen')->assertSee('Selada 150 kg · Pakcoy 0 kg');
        $this->actingAs($owner)->get(route('dashboard'))->assertOk();
        $this->actingAs($owner)->get(route('reports.index'))->assertOk();
        $this->assertSame(150.0, (float) Product::all()->sum(fn ($p) => $p->estimatedFromTables()));
    }

    public function test_mulai_tanam_cepat_memakai_tanggal_hari_ini_untuk_staf_dan_pemilik(): void
    {
        foreach (['staf', 'pemilik'] as $role) {
            $user = User::where('role', $role)->first();
            $t = $this->meja(null);

            $this->actingAs($user)->post(route('tables.plant', $t), [])
                ->assertRedirect(route('tables.index', ['sayur' => 'selada']))->assertSessionHas('baru_ditanam', $t->id);

            $t->refresh();
            $this->assertSame(today()->toDateString(), $t->planted_at->toDateString());
            $this->assertSame('tanam', $t->status);

            // meja yang sudah ditanami tidak bisa ditimpa lewat tombol cepat
            $this->actingAs($user)->post(route('tables.plant', $t), [])->assertSessionHasErrors('product_id');
        }
    }

    public function test_meja_pakcoy_tidak_bisa_ditanami_selada(): void
    {
        $selada = Product::forType('selada');
        $pakcoy = ProductionTable::where('product_id', Product::forType('pakcoy')->id)->empty()->first();

        foreach (['staf', 'pemilik'] as $role) {
            $user = User::where('role', $role)->first();
            $this->actingAs($user)->post(route('tables.plant', $pakcoy), ['product_id' => $selada->id])->assertSessionHasErrors('product_id');
            $this->actingAs($user)->put(route('tables.update', $pakcoy), ['status' => 'tanam', 'product_id' => $selada->id, 'planted_at' => today()->toDateString()])
                ->assertSessionHasErrors('product_id');
            $this->assertSame('kosong', $pakcoy->fresh()->status);
            $this->assertNull($pakcoy->fresh()->planted_at);
        }

        // tanpa memilih sayur, meja pakcoy otomatis ditanami pakcoy
        $this->actingAs(User::where('role', 'staf')->first())->post(route('tables.plant', $pakcoy), [])
            ->assertRedirect(route('tables.index', ['sayur' => 'pakcoy']));
        $this->assertSame('tanam', $pakcoy->fresh()->status);
        $this->assertSame(Product::forType('pakcoy')->id, $pakcoy->fresh()->product_id);
    }

    public function test_pemilik_menambah_meja_dengan_nomor_melanjutkan(): void
    {
        $owner = User::where('role', 'pemilik')->first();
        $pakcoy = Product::forType('pakcoy');

        $this->actingAs($owner)->get(route('tables.create'))->assertOk();
        $this->actingAs($owner)->post(route('tables.store'), ['product_id' => $pakcoy->id, 'jumlah' => 0])->assertSessionHasErrors('jumlah');
        $this->actingAs($owner)->post(route('tables.store'), ['product_id' => $pakcoy->id, 'jumlah' => 21])->assertSessionHasErrors('jumlah');
        $this->actingAs($owner)->post(route('tables.store'), ['jumlah' => 2])->assertSessionHasErrors('product_id');

        $this->actingAs($owner)->post(route('tables.store'), ['product_id' => $pakcoy->id, 'jumlah' => 3])
            ->assertRedirect(route('tables.index', ['sayur' => 'pakcoy']));
        $this->assertSame(range(1, 9), ProductionTable::where('product_id', $pakcoy->id)->orderBy('number')->pluck('number')->all());
        $this->assertSame('kosong', ProductionTable::where('product_id', $pakcoy->id)->where('number', 9)->first()->status);
        $this->assertSame(14, ProductionTable::where('product_id', Product::forType('selada')->id)->count());
    }

    public function test_staf_tidak_bisa_menambah_atau_menonaktifkan_meja(): void
    {
        $staf = User::where('role', 'staf')->first();
        $t = $this->meja(null);
        $before = ProductionTable::count();

        $this->actingAs($staf)->get(route('tables.create'))->assertForbidden();
        $this->actingAs($staf)->post(route('tables.store'), ['product_id' => $t->product_id, 'jumlah' => 2])->assertForbidden();
        $this->actingAs($staf)->patch(route('tables.deactivate', $t))->assertForbidden();
        $this->assertSame($before, ProductionTable::count());
        $this->assertTrue($t->fresh()->is_active);

        $this->actingAs($staf)->get(route('tables.index'))->assertDontSee('Tambah meja');
        $this->actingAs($staf)->get(route('tables.edit', $t))->assertDontSee('Nonaktifkan');
        $owner = User::where('role', 'pemilik')->first();
        $this->actingAs($owner)->get(route('tables.index'))->assertSee('Tambah meja');
        $this->actingAs($owner)->get(route('tables.edit', $t))->assertSee('Nonaktifkan');
    }

    public function test_pemilik_menonaktifkan_meja_kosong_saja(): void
    {
        $owner = User::where('role', 'pemilik')->first();
        $kosong = $this->meja(null);
        $tanam = ProductionTable::where('product_id', $kosong->product_id)->whereNotNull('planted_at')->first();

        $this->actingAs($owner)->patch(route('tables.deactivate', $tanam))->assertSessionHasErrors('status');
        $this->assertTrue($tanam->fresh()->is_active);

        $this->actingAs($owner)->patch(route('tables.deactivate', $kosong))->assertRedirect();
        $this->assertFalse($kosong->fresh()->is_active);

        $html = $this->actingAs($owner)->get(route('tables.index'))->assertSee('Selada Keriting Hijau · 13 meja')->getContent();
        $this->assertSame(13, substr_count($html, '<article class="meja-card"'));
        $this->assertStringNotContainsString($kosong->label().'</h3>', $html);
        $this->assertSame(1, preg_match('/data-count="kosong">2</', $html));
    }

    public function test_input_panen_menampilkan_sayur_dan_meja_siap_panen_saja(): void
    {
        $staf = User::where('role', 'staf')->first();
        $pakcoy = ProductionTable::where('product_id', Product::forType('pakcoy')->id)->whereNotNull('planted_at')->first();
        $pakcoy->update(['planted_at' => today()->subDays(47)]);

        $html = $this->actingAs($staf)->get(route('harvests.index'))->assertOk()->getContent();
        preg_match_all('/<option value="\d+"[^>]*>((?:Selada|Pakcoy) · Meja \d+)<\/option>/', $html, $m);
        $this->assertCount(6, $m[1]); // 5 selada + 1 pakcoy yang sudah 47 hari
        $this->assertContains('Pakcoy · Meja '.str_pad($pakcoy->number, 2, '0', STR_PAD_LEFT), $m[1]);
        $this->assertStringNotContainsString('name="product_id"', $html); // sayur tidak dipilih manual

        $stock = Product::forType('pakcoy')->stock_kg;
        $this->actingAs($staf)->post(route('harvests.store'), ['production_table_id' => $pakcoy->id, 'harvested_at' => today()->toDateString(), 'weight_kg' => 20])
            ->assertRedirect(route('tables.index', ['sayur' => 'pakcoy']));
        $this->assertEquals($stock + 20, Product::forType('pakcoy')->stock_kg);
        $this->assertSame('kosong', $pakcoy->fresh()->status);
        $this->assertSame(Product::forType('pakcoy')->id, $pakcoy->fresh()->product_id); // jenis meja tetap pakcoy

        // meja yang belum siap atau sudah dinonaktifkan ditolak
        $tanam = ProductionTable::where('product_id', Product::forType('selada')->id)->get()->firstWhere('status', 'tanam');
        $this->actingAs($staf)->post(route('harvests.store'), ['production_table_id' => $tanam->id, 'harvested_at' => today()->toDateString(), 'weight_kg' => 5])->assertSessionHasErrors('production_table_id');
        $siap = ProductionTable::ready()->first();
        $siap->update(['is_active' => false]);
        $this->actingAs($staf)->post(route('harvests.store'), ['production_table_id' => $siap->id, 'harvested_at' => today()->toDateString(), 'weight_kg' => 5])->assertSessionHasErrors('production_table_id');
    }

    public function test_halaman_meja_terbuka_untuk_pemilik_dan_staf(): void
    {
        foreach (['pemilik', 'staf'] as $role) {
            $user = User::where('role', $role)->first();
            $this->actingAs($user)->get('/admin/meja')->assertOk()->assertSee('meja-svg');
            $this->actingAs($user)->get('/admin/meja?sayur=pakcoy')->assertOk()->assertSee('meja-svg');
        }
    }

    public function test_komponen_meja_jalan_hanya_dengan_meja_dan_anim(): void
    {
        $t = $this->meja(null);
        foreach ([null, 'tanam', 'panen'] as $anim) {
            $html = \Illuminate\Support\Facades\Blade::render('<x-meja-hidroponik :meja="$m" :anim="$a" />', ['m' => $t, 'a' => $anim]);
            $this->assertStringContainsString('<svg', $html);
        }
        $this->assertStringContainsString('<svg', \Illuminate\Support\Facades\Blade::render('<x-meja-hidroponik :meja="$m" />', ['m' => $t]));
    }

    public function test_pilihan_sayur_di_url_memisahkan_daftar_meja(): void
    {
        $staf = User::where('role', 'staf')->first();

        $html = $this->actingAs($staf)->get(route('tables.index'))->assertOk()
            ->assertSee('Selada Keriting Hijau · 14 meja')->assertSee('Pakcoy · 6 meja')->getContent();
        $this->assertSame(14, substr_count($html, '<article class="meja-card"'));

        $html = $this->actingAs($staf)->get(route('tables.index', ['sayur' => 'pakcoy']))->assertOk()->getContent();
        $this->assertSame(6, substr_count($html, '<article class="meja-card"'));
        $this->assertSame(2, preg_match_all('/data-state="tanam"/', $html) - 0);
        $this->assertSame(4, substr_count($html, '>Mulai tanam</button>'));
        $this->assertStringNotContainsString('<circle', $html); // pakcoy: daun tegak, bukan lingkaran selada
        $this->assertSame(4, preg_match_all('/data-state="kosong"/', $html));
        $this->assertStringContainsString('href="'.route('tables.index', ['sayur' => 'pakcoy']).'"', $html);

        // nilai sayur yang tidak dikenal kembali ke selada
        $html = $this->actingAs($staf)->get(route('tables.index', ['sayur' => 'bayam']))->getContent();
        $this->assertSame(14, substr_count($html, '<article class="meja-card"'));
    }

    public function test_sayur_tanpa_meja_menampilkan_pesan_kosong(): void
    {
        ProductionTable::where('product_id', Product::forType('pakcoy')->id)->delete();
        $this->actingAs(User::where('role', 'staf')->first())->get(route('tables.index', ['sayur' => 'pakcoy']))
            ->assertOk()->assertSee('Belum ada meja untuk Pakcoy');
    }

    public function test_gambar_meja_punya_24_tanaman_sesuai_sayur_dan_umur(): void
    {
        $selada = Product::where('name', 'like', 'Selada%')->first();
        $pakcoy = Product::where('name', 'Pakcoy')->first();
        $t = $this->meja(20);

        $html = \Illuminate\Support\Facades\Blade::render('<x-meja-hidroponik :meja="$m" />', ['m' => $t->fresh()]);
        $this->assertSame(24, substr_count($html, 'class="plant"'));
        $this->assertSame(24, preg_match_all('/data-urut="\d+"/', $html));
        $this->assertStringContainsString('viewBox="0 0 300 175"', $html);
        $this->assertStringContainsString('--s: '.round(0.22 + 0.7 * 20 / 45, 3), $html);
        $this->assertStringContainsString('<circle', $html);
        $this->assertStringNotContainsString('meja-siap', $html);

        $t = ProductionTable::where('product_id', $pakcoy->id)->first();
        $t->update(['planted_at' => today()->subDays(46)]);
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
        $this->assertSame(array_merge(array_fill(0, 5, 'siap_panen'), array_fill(0, 7, 'tanam'), array_fill(0, 2, 'kosong')), $m[1]);
        $this->assertSame(14, substr_count($html, 'class="meja-svg'));
        $this->assertSame(12, substr_count($html, '>Panen</a>')); // blok Panen ikut dirender di kartu tanam, disembunyikan CSS sampai umur 45 hari
        $this->assertSame(2, substr_count($html, '>Mulai tanam</button>'));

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

            $this->actingAs($user)->post(route('tables.plant', $t), []);
            $html = $this->actingAs($user)->get(route('tables.index'))->getContent();
            $this->assertSame(1, substr_count($html, 'meja-anim-tanam'));

            // setelah dimuat ulang tanpa flash, animasi hilang
            $this->assertStringNotContainsString('meja-anim-tanam', $this->actingAs($user)->get(route('tables.index'))->getContent());

            // panen meja siap panen
            $ready = ProductionTable::ready()->first();
            $stock = Product::find($ready->product_id)->stock_kg;
            $this->actingAs($user)->post(route('harvests.store'), ['production_table_id' => $ready->id, 'harvested_at' => today()->toDateString(), 'weight_kg' => 28.5])
                ->assertRedirect(route('tables.index', ['sayur' => 'selada']))->assertSessionHas('baru_dipanen', $ready->id);
            $this->assertEquals($stock + 28.5, Product::find($ready->product_id)->stock_kg);
            $this->assertSame('kosong', $ready->fresh()->status);

            $html = $this->actingAs($user)->get(route('tables.index'))->getContent();
            $this->assertSame(1, substr_count($html, 'meja-anim-panen'));
            $this->assertSame(24, substr_count($html, 'class="plant"') - 24 * ProductionTable::query()->where('product_id', Product::forType('selada')->id)->whereNotNull('planted_at')->count());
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
        $this->assertSame(12, preg_match_all('/data-age="\d+"/', $html));
    }
}
