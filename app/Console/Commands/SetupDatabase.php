<?php

namespace App\Console\Commands;

use App\Enums\BackOfficeRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use PDOException;

class SetupDatabase extends Command
{
    protected $signature = 'app:setup-database';

    protected $description = 'Prepare a MariaDB or MySQL database and create its first administrator';

    protected function validateDatabase(): bool
    {
        if (! in_array(DB::getDriverName(), ['mariadb', 'mysql'], true)) {
            $this->error('Set DB_CONNECTION=mariadb or mysql in .env. If this installation already has data in another database, copy the data before switching connections.');

            return false;
        }

        try {
            DB::connection()->getPdo();
        } catch (PDOException $exception) {
            $this->error(match ((int) ($exception->errorInfo[1] ?? $exception->getCode())) {
                1049 => 'Create the database named in DB_DATABASE using phpMyAdmin, then run launcher 2 again.',
                1044, 1045 => 'Check DB_USERNAME, DB_PASSWORD, and database permissions in .env, then run launcher 2 again.',
                default => 'Start MySQL in XAMPP Control Panel and check DB_HOST and DB_PORT in .env, then run launcher 2 again.',
            });

            return false;
        }

        return true;
    }

    public function handle(): int
    {
        $lock = fopen(storage_path('framework/cache/setup-database.lock'), 'c');
        if ($lock === false) {
            $this->error('Unable to open the database setup lock.');

            return self::FAILURE;
        }

        try {
            if (! flock($lock, LOCK_EX | LOCK_NB)) {
                $this->error('Another database setup is already running in this project folder.');

                return self::FAILURE;
            }

            return $this->validateDatabase() ? $this->prepareDatabase() : self::FAILURE;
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
