<?php

namespace App\Console\Commands;

use App\Enums\BackOfficeRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CreateBackOfficeUser extends Command
{
    protected $signature = 'back-office:create-user
                            {role : shop, admin, or employee}
                            {--temporary-password : Require a password change on first sign-in}';

    protected $description = 'Create a shop, admin, or employee account for the back office';

    public function handle(): int
    {
        $role = BackOfficeRole::tryFrom($this->argument('role'));

        if ($role === null) {
            $this->error('Choose shop, admin, or employee as the account role.');

            return self::FAILURE;
        }

        $profile = Validator::make([
            'name' => $this->ask('Name'),
            'email' => $this->ask('Email'),
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class)],
        ]);

        if ($profile->fails()) {
            foreach ($profile->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $temporary = $this->option('temporary-password');
        $minimumLength = $temporary ? 8 : 12;
        $label = $temporary ? 'Temporary password' : 'Password';
        $password = $this->secret("{$label} (at least {$minimumLength} characters, up to 72 bytes)", false);

        if (! is_string($password) || mb_strlen($password) < $minimumLength || strlen($password) > 72 || str_contains($password, "\0")) {
            $this->error("Enter a password with at least {$minimumLength} characters and at most 72 bytes.");

            return self::FAILURE;
        }

        if ($password !== $this->secret('Confirm password', false)) {
            $this->error('The passwords do not match.');

            return self::FAILURE;
        }

        $user = new User($profile->validated() + ['password' => $password]);
        $user->back_office_role = $role;
        $user->must_change_password = $temporary;
        $user->save();

        $this->info('Back-office account created.');

        return self::SUCCESS;
    }
}
