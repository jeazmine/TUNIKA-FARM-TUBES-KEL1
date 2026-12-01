<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductionTable;
use Illuminate\Database\Seeder;

/**
 * 20 meja contoh: 14 selada dan 6 pakcoy. Tanggal mulai tanam dihitung dari hari ini
 * supaya demo selalu bervariasi. Aman dijalankan ulang: meja dicari berdasarkan
 * (sayur, nomor) dan datanya diperbarui.
 * Jalankan sendiri: php artisan db:seed --class=ProductionTableSeeder
 */
class ProductionTableSeeder extends Seeder
{
    public function run(): void
    {
        $selada = Product::where('name', 'like', 'Selada%')->first();
        $pakcoy = Product::where('name', 'like', '%pakcoy%')->first();

        // Umur dalam hari per nomor meja; null = kosong.
        // Selada: 5 siap panen (46-50), 7 tanam (10-40), 2 kosong.
        $this->seedTables($selada, [46, 48, 50, 47, 49, 40, 33, 27, 20, 14, 10, 12, null, null]);
        // Pakcoy: 2 tanam (5-20), 4 kosong.
        $this->seedTables($pakcoy, [20, 5, null, null, null, null]);
    }

    private function seedTables(?Product $product, array $ages): void
    {
        if (! $product) {
            return;
        }

        foreach ($ages as $i => $age) {
            $table = ProductionTable::firstOrNew(['product_id' => $product->id, 'number' => $i + 1]);
            $table->forceFill(['planted_at' => $age === null ? null : today()->subDays($age), 'is_active' => true])->save();
            $table->syncStoredStatus();
        }
    }
}
