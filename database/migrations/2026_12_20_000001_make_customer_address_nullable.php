<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->text('address')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('customers')
            ->whereNull('address')
            ->update(['address' => '']);

        Schema::table('customers', function (Blueprint $table) {
            $table->text('address')->nullable(false)->change();
        });
    }
};
