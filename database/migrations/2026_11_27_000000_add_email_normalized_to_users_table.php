<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $email = $table->string('email_normalized')->nullable();
            if (in_array(DB::getDriverName(), ['mariadb', 'mysql'], true)) {
                $email->collation('utf8mb4_bin');
            }
        });

        $this->backfillUniqueEmails();

        // SQLite cannot add a UNIQUE column in ALTER TABLE, so index it separately.
        Schema::table('users', function (Blueprint $table): void {
            $table->unique('email_normalized');
        });
    }

    private function backfillUniqueEmails(): void
    {
        $ids = [];
        $duplicated = [];

        foreach (DB::table('users')->whereNotNull('email')->orderBy('id')->get(['id', 'email']) as $user) {
            $email = Str::lower(trim((string) $user->email));

            if ($email === '') {
                continue;
            }

            if (isset($ids[$email])) {
                $duplicated[$email] = true;
            } else {
                $ids[$email] = $user->id;
            }
        }

        // Legacy accounts that already share a spelling stay unindexed so they
        // remain editable; every other account gets database-level protection.
        foreach ($ids as $email => $id) {
            if (! isset($duplicated[$email])) {
                DB::table('users')->where('id', $id)->update(['email_normalized' => $email]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['email_normalized']);
            $table->dropColumn('email_normalized');
        });
    }
};
