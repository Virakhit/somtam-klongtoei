<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tables', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 80)->unique();
            $table->timestamps();
        });

        Schema::create('table_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('table_id')->constrained('tables')->restrictOnDelete();
            $table->text('qr_token');
            $table->char('qr_token_hash', 64)->unique();
            $table->timestamp('opened_at');
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->index(['table_id', 'opened_at']);

            if (in_array(DB::getDriverName(), ['mariadb', 'mysql'], true)) {
                $table->unsignedBigInteger('open_table_id')->nullable()
                    ->virtualAs('CASE WHEN closed_at IS NULL THEN table_id END');
                $table->unique('open_table_id', 'table_sessions_one_open_per_table');
            }
        });

        if (! in_array(DB::getDriverName(), ['mariadb', 'mysql'], true)) {
            DB::statement('CREATE UNIQUE INDEX table_sessions_one_open_per_table ON table_sessions (table_id) WHERE closed_at IS NULL');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('table_sessions');
        Schema::dropIfExists('tables');
    }
};
