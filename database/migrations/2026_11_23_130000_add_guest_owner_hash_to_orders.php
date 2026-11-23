<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->char('guest_owner_hash', 64)->nullable();
            $table->index(['table_session_id', 'guest_owner_hash', 'id']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['table_session_id', 'guest_owner_hash', 'id']);
            $table->dropColumn('guest_owner_hash');
        });
    }
};
