<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Total pesanan = harga sayur (subtotal) + ongkir. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedBigInteger('subtotal')->default(0)->after('source');
            $table->unsignedBigInteger('shipping_fee')->default(0)->after('subtotal');
            $table->decimal('shipping_distance_km', 6, 1)->default(0)->after('shipping_fee');
            $table->string('distance_source', 20)->default('kecamatan')->after('shipping_distance_km');
            $table->decimal('dest_lat', 10, 7)->nullable()->after('distance_source');
            $table->decimal('dest_lng', 10, 7)->nullable()->after('dest_lat');
        });

        // Pesanan lama belum mengenal ongkir: seluruh totalnya adalah harga sayur.
        DB::table('orders')->update(['subtotal' => DB::raw('total'), 'shipping_fee' => 0, 'distance_source' => 'kecamatan']);
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['subtotal', 'shipping_fee', 'shipping_distance_km', 'distance_source', 'dest_lat', 'dest_lng']);
        });
    }
};
