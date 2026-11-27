<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        $this->alterSessions(true);
    }

    public function down(): void
    {
        $this->alterSessions(false);
    }

    private function alterSessions(bool $pickup): void
    {
        $usesGeneratedIndex = in_array(DB::getDriverName(), ['mariadb', 'mysql'], true);

        $change = function () use ($pickup, $usesGeneratedIndex): void {
            if (! $pickup && DB::table('table_sessions')->whereNull('table_id')->exists()) {
                throw new RuntimeException('Pickup history must be retained before reverting this migration.');
            }

            if (! $usesGeneratedIndex) {
                // SQLite's schema rebuild does not retain partial index predicates.
                DB::statement('DROP INDEX table_sessions_one_open_per_table');
            }
            Schema::table('table_sessions', function (Blueprint $table) use ($pickup): void {
                $table->foreignId('table_id')->nullable($pickup)->change();
                $table->text('qr_token')->nullable($pickup)->change();
                $table->char('qr_token_hash', 64)->nullable($pickup)->change();
            });
            Schema::table('table_sessions', function (Blueprint $table) use ($pickup): void {
                if ($pickup) {
                    $table->uuid('pickup_request_id')->nullable()->unique();
                } else {
                    $table->dropUnique(['pickup_request_id']);
                    $table->dropColumn('pickup_request_id');
                }
            });
            if (! $usesGeneratedIndex) {
                DB::statement('CREATE UNIQUE INDEX table_sessions_one_open_per_table ON table_sessions (table_id) WHERE closed_at IS NULL');
            }
        };

        if ($usesGeneratedIndex) {
            $change();
        } elseif (DB::getDriverName() === 'sqlite') {
            Schema::withoutForeignKeyConstraints(fn () => DB::transaction($change));
        } else {
            DB::transaction($change);
        }
    }
};
