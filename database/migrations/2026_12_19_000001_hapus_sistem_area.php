<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Lokasi pelanggan kini berbasis koordinat, jadi tabel areas dan customers.area_id dibuang. */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('customers', 'area_id')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->dropConstrainedForeignId('area_id');
            });
        }

        Schema::dropIfExists('areas');
    }

    public function down(): void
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
            $table->foreignId('area_id')->nullable()->after('address')->constrained('areas')->nullOnDelete();
        });
    }
};
