<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Alur baru: pesanan baru masuk setelah bukti transfer diunggah (status menunggu_verifikasi),
 * dan stok ditahan sejak saat itu. Data lama diubah tanpa menghapus apa pun.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // enum lama diganti string supaya nilai status baru bisa dipakai di MySQL maupun SQLite
            $table->string('status', 30)->default('menunggu_verifikasi')->change();
            $table->string('cancel_note', 200)->nullable()->after('payment_reject_note');
        });

        $restore = function ($order) {
            foreach (DB::table('order_items')->where('order_id', $order->id)->get() as $item) {
                DB::table('products')->where('id', $item->product_id)->increment('stock_kg', $item->qty_kg);
            }
        };
        $hold = function ($order) {
            foreach (DB::table('order_items')->where('order_id', $order->id)->get() as $item) {
                $stock = (float) DB::table('products')->where('id', $item->product_id)->value('stock_kg');
                DB::table('products')->where('id', $item->product_id)->update(['stock_kg' => max(0, $stock - $item->qty_kg)]);
            }
        };

        foreach (DB::table('orders')->whereIn('status', ['baru', 'dikonfirmasi', 'dikirim'])->get() as $order) {
            // Sudah ada bukti unggahan, atau sudah tercatat lunas: pembayarannya dianggap ada.
            $paid = $order->payment_proof !== null || $order->payment_status === 'lunas';

            if (! $paid) {
                // Belum ada bukti dan belum selesai: dibatalkan. Stok hanya dikembalikan jika sebelumnya sudah dikurangi.
                if ($order->status !== 'baru') {
                    $restore($order);
                }
                DB::table('orders')->where('id', $order->id)->update([
                    'status' => 'dibatalkan', 'cancel_note' => 'Tidak ada bukti pembayaran',
                ]);

                continue;
            }

            if ($order->status === 'baru') {
                // Pesanan baru belum menahan stok di alur lama, sekarang harus.
                $hold($order);
                $next = $order->payment_status === 'lunas' ? 'diproses' : 'menunggu_verifikasi';
                DB::table('orders')->where('id', $order->id)->update(['status' => $next]);
            } elseif ($order->status === 'dikonfirmasi') {
                DB::table('orders')->where('id', $order->id)->update(['status' => 'diproses']);
            }
        }
    }

    public function down(): void
    {
        // Pengembalian otomatis tidak aman (stok sudah bergerak), jadi hanya struktur yang dibalik.
        DB::table('orders')->where('status', 'menunggu_verifikasi')->update(['status' => 'baru']);
        DB::table('orders')->where('status', 'diproses')->update(['status' => 'dikonfirmasi']);

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('cancel_note');
        });
    }
};
