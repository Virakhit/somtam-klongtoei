<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shop_settings', fn (Blueprint $table) => $table
            ->string('stock_shortage_mode', 20)->default('check_manually'));
    }

    public function down(): void
    {
        Schema::table('shop_settings', fn (Blueprint $table) => $table->dropColumn('stock_shortage_mode'));
    }
};
