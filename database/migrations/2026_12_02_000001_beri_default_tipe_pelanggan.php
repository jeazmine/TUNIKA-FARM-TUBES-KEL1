<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tipe pelanggan tidak dipakai lagi. Kolomnya dibiarkan, diberi default supaya form tanpa tipe tetap tersimpan. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('type', 20)->default('Lainnya')->change();
        });
    }

    public function down(): void
    {
        // dibiarkan: mengembalikan enum berisiko menolak nilai yang sudah tersimpan
    }
};
