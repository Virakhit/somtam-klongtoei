<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', fn (Blueprint $table) => $table->unsignedInteger('preparation_cancelled_quantity')->default(0));
        Schema::table('order_item_cancellations', fn (Blueprint $table) => $table->boolean('before_preparation')->nullable());

        // Every adjustment on an order still awaiting preparation occurred before preparation.
        $unstartedOrders = DB::table('orders')->select('id')->whereIn('status', ['pending', 'accepted']);
        DB::table('order_items')->whereIn('order_id', $unstartedOrders)->where('cancelled_quantity', '>', 0)
            ->update(['preparation_cancelled_quantity' => DB::raw('cancelled_quantity')]);
        DB::table('order_item_cancellations')
            ->whereIn('order_item_id', DB::table('order_items')->select('id')->where('preparation_cancelled_quantity', '>', 0))
            ->update(['before_preparation' => true]);
    }

    public function down(): void
    {
        Schema::table('order_item_cancellations', fn (Blueprint $table) => $table->dropColumn('before_preparation'));
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn('preparation_cancelled_quantity'));
    }
};
