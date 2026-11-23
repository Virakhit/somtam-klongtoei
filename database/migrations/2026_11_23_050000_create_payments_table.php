<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('table_session_id')->unique()->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('net_satang');
            $table->unsignedBigInteger('discount_satang')->default(0);
            $table->foreignId('confirmed_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('confirmed_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
