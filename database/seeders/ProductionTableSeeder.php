<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductionTable;
use Illuminate\Database\Seeder;

/**
 * 14 meja contoh. Tanggal mulai tanam dihitung dari hari ini supaya demo selalu bervariasi.
 * Aman dijalankan ulang: meja dicari berdasarkan nomor dan datanya diperbarui.
 * Jalankan sendiri: php artisan db:seed --class=ProductionTableSeeder
 */
class ProductionTableSeeder extends Seeder
{
    public function run(): void
    {
        $selada = Product::where('name', 'like', 'Selada%')->first();
        $pakcoy = Product::where('name', 'Pakcoy')->first();

        // [sayur, umur dalam hari]: 5 siap panen (46-50), 6 tanam (10-40), 3 kosong
        $layout = [
            [$selada, 46], [$selada, 48], [$pakcoy, 47], [$selada, 50], [$pakcoy, 49],
            [$selada, 40], [$pakcoy, 33], [$selada, 27], [$pakcoy, 20], [$selada, 14], [$pakcoy, 10],
            [null, null], [null, null], [null, null],
        ];

        foreach ($layout as $i => [$product, $age]) {
            $plantedAt = $age ? today()->subDays($age) : null;
            $table = ProductionTable::firstOrNew(['number' => $i + 1]);
            $table->forceFill(['product_id' => $product?->id, 'planted_at' => $plantedAt])->save();
            $table->syncStoredStatus();
        }
    }
}
