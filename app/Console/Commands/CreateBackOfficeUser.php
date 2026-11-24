<?php

namespace App\Console\Commands;

use App\Enums\BackOfficeRole;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Symfony\Component\Console\Exception\MissingInputException;

class CreateBackOfficeUser extends Command
{
    protected $signature = 'back-office:create-user
                            {role : shop, admin, or employee}
                            {--temporary-password : Require a password change on first sign-in}
                            {--mask-password : Show asterisks for password input in a Windows console}';

    protected $description = 'Create a shop, admin, or employee account for the back office';

    public function handle(): int
    {
        $role = BackOfficeRole::tryFrom($this->argument('role'));

        if ($role === null) {
            $this->error('Choose shop, admin, or employee as the account role.');

            return self::FAILURE;
        }

        try {
            return $this->createUser($role);
        } catch (MissingInputException) {
            $this->error('Account setup stopped while waiting for input. Reopen the setup launcher in a Windows console or rerun this command in an interactive terminal.');

            return self::FAILURE;
        }
    }

    private function createUser(BackOfficeRole $role): int
    {
        $profile = Validator::make([
            'name' => $this->readAnswer('Name'),
            'email' => $this->readAnswer('Email'),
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
        $password = $this->readAnswer("{$label} (at least {$minimumLength} characters, up to 72 bytes)", secret: true);

        if (! is_string($password) || mb_strlen($password) < $minimumLength || strlen($password) > 72 || str_contains($password, "\0")) {
            $this->error("Enter a password with at least {$minimumLength} characters and at most 72 bytes.");

            return self::FAILURE;
        }

        if ($password !== $this->readAnswer('Confirm password', secret: true)) {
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

    private function readAnswer(string $prompt, bool $secret = false): ?string
    {
        if (! $this->option('mask-password') || PHP_OS_FAMILY !== 'Windows' || ! $this->input->isInteractive() || ! stream_isatty(STDIN)) {
            return $secret ? $this->secret($prompt, false) : $this->ask($prompt);
        }

        $this->output->write("{$prompt}: ");

        // Read-Host handles console text directly. Answers return as UTF-8 over a private pipe.
        $read = $secret
            ? '$answer = [System.Net.NetworkCredential]::new("", (Read-Host -AsSecureString)).Password'
            : '$answer = Read-Host';
        $script = <<<'POWERSHELL'
            $ErrorActionPreference = 'Stop'
            %s
            $bytes = [System.Text.Encoding]::UTF8.GetBytes($answer)
            [Console]::OpenStandardOutput().Write($bytes, 0, $bytes.Length)
            POWERSHELL;

        $process = proc_open(['powershell.exe', '-NoLogo', '-NoProfile', '-Command', sprintf($script, $read)], [
            0 => STDIN,
            1 => ['pipe', 'w'],
            2 => STDERR,
        ], $pipes);

        if (! is_resource($process)) {
            throw new MissingInputException;
        }

        $answer = stream_get_contents($pipes[1]);
        fclose($pipes[1]);

        if (proc_close($process) !== 0 || ! is_string($answer)) {
            throw new MissingInputException;
        }

        return trim($answer);
    }
}
