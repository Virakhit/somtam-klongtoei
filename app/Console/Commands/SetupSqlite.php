<?php

namespace App\Console\Commands;

use Illuminate\Support\Facades\DB;

class SetupSqlite extends SetupDatabase
{
    protected $signature = 'app:setup-sqlite';

    protected $description = 'Prepare a local SQLite database and create its first administrator';

    protected function validateDatabase(): bool
    {
        if (DB::getDefaultConnection() !== 'sqlite' || DB::connection()->getDriverName() !== 'sqlite') {
            $this->error('Setup requires DB_CONNECTION=sqlite. The current database was left untouched. Use a separate copy for a new SQLite installation.');

            return false;
        }

        $database = DB::connection()->getDatabaseName();
        if ($database === ':memory:' || str_contains($database, 'mode=memory') || str_starts_with($database, 'file::memory:')) {
            $this->error('Setup requires a SQLite file on disk. Remove DB_DATABASE from .env to use database/database.sqlite.');

            return false;
        }

        return true;
    }
}
