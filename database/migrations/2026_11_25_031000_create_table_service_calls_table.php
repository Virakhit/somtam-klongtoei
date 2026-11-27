<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('table_service_calls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('table_session_id')->constrained()->cascadeOnDelete();
            $table->timestamp('requested_at');
            $table->timestamp('acknowledged_at')->nullable();
            $table->foreignId('acknowledged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->index(['table_session_id', 'id']);

            if (in_array(DB::getDriverName(), ['mariadb', 'mysql'], true)) {
                $table->unsignedBigInteger('pending_table_session_id')->nullable()
                    ->virtualAs('CASE WHEN acknowledged_at IS NULL THEN table_session_id END');
                $table->unique('pending_table_session_id', 'table_service_calls_one_pending_per_round');
            }
        });

        if (! in_array(DB::getDriverName(), ['mariadb', 'mysql'], true)) {
            DB::statement('CREATE UNIQUE INDEX table_service_calls_one_pending_per_round ON table_service_calls (table_session_id) WHERE acknowledged_at IS NULL');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('table_service_calls');
    }
};
