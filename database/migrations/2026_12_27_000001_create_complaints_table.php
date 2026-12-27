<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_item_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('qty_kg', 8, 1)->nullable();
            $table->string('type', 20);
            $table->text('description');
            $table->string('photo')->nullable();
            $table->string('requested', 20);
            $table->string('refund_account', 100)->nullable();
            $table->string('status', 20)->default('diajukan')->index();
            $table->string('resolution', 20)->nullable();
            $table->unsignedInteger('refund_amount')->nullable();
            $table->date('replacement_date')->nullable();
            $table->string('staff_note', 300)->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('complaints');
    }
};
