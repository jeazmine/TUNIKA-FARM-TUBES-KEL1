<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/** Link status unik per pesanan (tanpa login) untuk pembeli. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('track_token', 32)->nullable()->unique()->after('code');
        });

        foreach (DB::table('orders')->whereNull('track_token')->pluck('id') as $id) {
            DB::table('orders')->where('id', $id)->update(['track_token' => Str::random(32)]);
        }
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['track_token']);
            $table->dropColumn('track_token');
        });
    }
};
