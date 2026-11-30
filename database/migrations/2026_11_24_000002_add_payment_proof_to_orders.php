<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pembayaran dilakukan pembeli langsung di website.
 * Pesanan baru muncul di panel pemilik dan staf setelah pembeli mengirim bukti bayar
 * (payment_submitted_at terisi), jadi pesanan yang belum dibayar tidak pernah tampil di sana.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_proof')->nullable()->after('payment_status');
            $table->timestamp('payment_submitted_at')->nullable()->after('payment_proof');
            $table->string('payment_reject_note', 200)->nullable()->after('payment_submitted_at');
        });

        // Pesanan lama yang sudah diproses staf tetap terlihat; yang masih "baru" dan belum lunas
        // menunggu pembeli membayar lewat website.
        DB::table('orders')
            ->where(fn ($q) => $q->where('status', '!=', 'baru')->orWhere('payment_status', 'lunas'))
            ->update(['payment_submitted_at' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['payment_proof', 'payment_submitted_at', 'payment_reject_note']);
        });
    }
};
