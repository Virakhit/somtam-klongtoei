<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->unsignedInteger('cancelled_quantity')->default(0);
        });

        Schema::create('order_item_cancellations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('table_session_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_item_id')->constrained()->restrictOnDelete();
            $table->uuid('request_id');
            $table->unsignedInteger('quantity');
            $table->string('reason', 16);
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('cancelled_by_name')->nullable();
            $table->timestamps();

            $table->unique(['table_session_id', 'request_id']);
            $table->index('order_item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_item_cancellations');
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('cancelled_quantity'));
    }
};
