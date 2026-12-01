<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Status meja hanya kosong, tanam, siap_panen. Nilai lama 'semai' dijadikan 'tanam'. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('production_tables', function (Blueprint $table) {
            $table->string('status', 20)->default('kosong')->change();
        });

        DB::table('production_tables')->where('status', 'semai')->update(['status' => 'tanam']);

        // Samakan kolom dengan umur sekarang (aplikasi tetap menghitung ulang setiap halaman dibuka).
        $limit = now()->subDays(45)->toDateString();
        DB::table('production_tables')->whereNull('planted_at')->update(['status' => 'kosong']);
        DB::table('production_tables')->whereNotNull('planted_at')->where('planted_at', '<=', $limit)->update(['status' => 'siap_panen']);
        DB::table('production_tables')->whereNotNull('planted_at')->where('planted_at', '>', $limit)->update(['status' => 'tanam']);
    }

    public function down(): void
    {
        // Nilai 'semai' lama tidak bisa dipulihkan; kolom dibiarkan.
    }
};
