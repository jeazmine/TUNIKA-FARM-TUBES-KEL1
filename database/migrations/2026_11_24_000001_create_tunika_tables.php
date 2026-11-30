<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Semua tabel inti Tunika Farm.
 * Urutan dibuat mengikuti relasi: tabel induk dulu, baru tabel anak.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Data master 1: produk sayur
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->unsignedInteger('price_per_kg');
            $table->decimal('stock_kg', 8, 1)->default(0);
            $table->decimal('min_stock_kg', 8, 1)->default(30);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Data master 2: pelanggan (resto, supplier, broker)
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->enum('type', ['Resto', 'Supplier', 'Broker', 'Lainnya']);
            $table->string('whatsapp', 15)->unique();
            $table->text('address');
            $table->timestamps();
        });

        // Data master 3: meja produksi hidroponik (14 meja)
        Schema::create('production_tables', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('number')->unique();
            $table->enum('status', ['kosong', 'semai', 'tanam', 'siap_panen'])->default('kosong');
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->date('planted_at')->nullable();
            $table->timestamps();
        });

        // Hasil panen: menambah stok produk
        Schema::create('harvests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_table_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->date('harvested_at');
            $table->decimal('weight_kg', 8, 1);
            $table->timestamps();
        });

        // Transaksi inti: pesanan
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('code', 12)->unique();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->date('delivery_date');
            $table->enum('status', ['baru', 'dikonfirmasi', 'dikirim', 'selesai', 'ditolak', 'dibatalkan'])->default('baru');
            $table->enum('payment_status', ['belum', 'lunas'])->default('belum');
            $table->date('paid_at')->nullable();
            $table->enum('source', ['website', 'whatsapp'])->default('website');
            $table->unsignedBigInteger('total')->default(0);
            $table->string('notes', 200)->nullable();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->decimal('qty_kg', 8, 1);
            $table->unsignedInteger('price_per_kg');   // harga saat pesanan dibuat
            $table->unsignedBigInteger('subtotal');
            $table->timestamps();
        });

        // Keuangan: pengeluaran (pemasukan diambil dari pesanan lunas)
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->date('spent_at');
            $table->string('category', 40);
            $table->string('description', 120);
            $table->unsignedBigInteger('amount');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });

        // Catatan aktivitas untuk dashboard pemilik
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('actor');
            $table->string('message');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('harvests');
        Schema::dropIfExists('production_tables');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('products');
    }
};
