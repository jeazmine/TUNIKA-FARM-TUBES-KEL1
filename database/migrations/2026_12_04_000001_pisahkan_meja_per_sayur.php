<?php

use App\Models\Product;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Setiap meja punya jenis sayur tetap. Kolom product_id kini berarti "jenis sayur meja ini"
 * (dulu: sayur yang sedang ditanam); meja kosong ditandai planted_at = null.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('production_tables', function (Blueprint $table) {
            $table->boolean('is_active')->default(true)->after('planted_at');
        });

        $selada = Product::where('name', 'like', 'Selada%')->orderBy('id')->first();
        $pakcoy = Product::where('name', 'like', '%pakcoy%')->orderBy('id')->first();

        if ($selada) {
            // Meja yang sedang ditanami pakcoy dikosongkan.
            if ($pakcoy) {
                DB::table('production_tables')->where('product_id', $pakcoy->id)
                    ->update(['status' => 'kosong', 'planted_at' => null]);
            }
            DB::table('production_tables')->update(['product_id' => $selada->id]);
        }

        // Nomor meja unik per sayur, bukan global.
        Schema::table('production_tables', function (Blueprint $table) {
            $table->dropUnique(['number']);
            $table->unique(['product_id', 'number']);
        });

        if ($pakcoy) {
            $now = now();
            $rows = [];
            foreach (range(1, 6) as $n) {
                $rows[] = ['number' => $n, 'status' => 'kosong', 'product_id' => $pakcoy->id, 'planted_at' => null, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now];
            }
            DB::table('production_tables')->insert($rows);
        }
    }

    public function down(): void
    {
        // Hapus meja pakcoy (nomornya bisa bentrok dengan selada) sebelum unique global dipulihkan.
        $pakcoy = Product::where('name', 'like', '%pakcoy%')->orderBy('id')->first();
        if ($pakcoy) {
            DB::table('production_tables')->where('product_id', $pakcoy->id)->delete();
        }

        Schema::table('production_tables', function (Blueprint $table) {
            $table->dropUnique(['product_id', 'number']);
            $table->unique('number');
        });
        Schema::table('production_tables', function (Blueprint $table) {
            $table->dropColumn('is_active');
        });
    }
};
