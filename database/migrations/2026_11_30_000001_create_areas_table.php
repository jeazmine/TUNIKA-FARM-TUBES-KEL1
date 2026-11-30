<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Data master area pengiriman: kota, kecamatan, dan jarak ke kebun.
 * Jarak menentukan minimal pesanan (lihat konstanta di model Area).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('areas', function (Blueprint $table) {
            $table->id();
            $table->string('city', 80);
            $table->string('district', 80);
            $table->decimal('distance_km', 5, 1);
            $table->timestamps();

            $table->unique(['city', 'district']);
        });

        Schema::table('customers', function (Blueprint $table) {
            // Nullable: pelanggan lama belum punya area sampai dilengkapi di menu Pelanggan.
            $table->foreignId('area_id')->nullable()->after('address')->constrained('areas')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('area_id');
        });
        Schema::dropIfExists('areas');
    }
};
