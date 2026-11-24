<?php

namespace App\Console\Commands;

use App\Enums\BackOfficeRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SetupSqlite extends Command
{
    protected $signature = 'app:setup-sqlite';

    protected $description = 'Prepare a local SQLite database and create its first administrator';

    public function handle(): int
    {
        if (DB::getDefaultConnection() !== 'sqlite' || DB::connection()->getDriverName() !== 'sqlite') {
            $this->error('Setup requires DB_CONNECTION=sqlite. The current database was left untouched. Use a separate copy for a new SQLite installation.');

            return self::FAILURE;
        }

        $database = DB::connection()->getDatabaseName();

        if ($database === ':memory:' || str_contains($database, 'mode=memory') || str_starts_with($database, 'file::memory:')) {
            $this->error('Setup requires a SQLite file on disk. Remove DB_DATABASE from .env to use database/database.sqlite.');

            return self::FAILURE;
        }

        $lock = fopen(storage_path('framework/cache/setup-sqlite.lock'), 'c');

        try {
            if (! flock($lock, LOCK_EX | LOCK_NB)) {
                $this->error('Another SQLite setup is already running in this project folder.');

                return self::FAILURE;
            }

            return $this->prepareDatabase();
        } finally {
            fclose($lock);
        }
    }

    private function prepareDatabase(): int
    {
        if (blank(config('app.key'))) {
            $this->call('key:generate', ['--force' => true]);

            if (blank(config('app.key'))) {
                return self::FAILURE;
            }
        }

        if ($this->call('migrate', ['--force' => true]) !== self::SUCCESS) {
            return self::FAILURE;
        }

        if (User::query()->where('back_office_role', BackOfficeRole::Admin->value)->exists()) {
            $this->info('An administrator account already exists. You can sign in with your existing credentials.');

            return self::SUCCESS;
        }

        if (! $this->input->isInteractive()) {
            $this->error('Run this setup in an interactive terminal to create the first administrator.');

            return self::FAILURE;
        }

        $this->info('Create the first administrator account. Password input is masked.');

        return $this->call('back-office:create-user', [
            'role' => BackOfficeRole::Admin->value,
            '--mask-password' => true,
        ]);
    }
}
