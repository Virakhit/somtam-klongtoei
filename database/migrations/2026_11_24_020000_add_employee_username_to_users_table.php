<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $email = $table->string('email')->nullable()->change();
            if (in_array(DB::getDriverName(), ['mariadb', 'mysql'], true)) {
                $email->collation('utf8mb4_bin');
            }
            $table->string('username', 64)->nullable()->unique();
            $table->string('back_office_session_version', 40)->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('users')->whereNull('email')->exists()) {
            throw new RuntimeException('Username-only accounts need email addresses before this migration can be rolled back.');
        }

        Schema::table('users', function (Blueprint $table): void {
            $email = $table->string('email')->nullable(false)->change();
            if (in_array(DB::getDriverName(), ['mariadb', 'mysql'], true)) {
                $email->collation('utf8mb4_bin');
            }
            $table->dropUnique(['username']);
            $table->dropColumn(['username', 'back_office_session_version']);
        });
    }
};
