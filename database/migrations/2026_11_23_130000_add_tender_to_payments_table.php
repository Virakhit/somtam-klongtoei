<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            // All payments confirmed before this migration used the QR checkout.
            $table->string('payment_method', 8)->default('qr');
            $table->unsignedBigInteger('cash_received_satang')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn(['payment_method', 'cash_received_satang']);
        });
    }
};
