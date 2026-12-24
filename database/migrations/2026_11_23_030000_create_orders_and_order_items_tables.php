<?php

use App\Enums\OrderStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('table_session_id')->constrained()->restrictOnDelete();
            $table->foreignId('placed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('source', 16);
            $table->string('status', 16)->default(OrderStatus::Pending->value);
            $table->unsignedBigInteger('total_satang');
            $table->uuid('request_id');
            $table->char('request_hash', 64);
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->unique(['table_session_id', 'request_id']);
            $table->index(['table_session_id', 'status']);
            $table->index(['status', 'id']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('menu_item_id')->constrained()->restrictOnDelete();
            $table->string('menu_item_name');
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('base_price_satang');
            if (\Illuminate\Support\Facades\DB::getDriverName() === 'mariadb' && version_compare(\Illuminate\Support\Facades\DB::selectOne('SELECT VERSION() AS version')->version, '10.2.7', '<')) $table->longText('options_snapshot'); else $table->json('options_snapshot');
            $table->unsignedBigInteger('unit_price_satang');
            $table->unsignedBigInteger('line_total_satang');

            $table->index('menu_item_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
