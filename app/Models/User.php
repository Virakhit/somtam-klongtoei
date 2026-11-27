<?php

namespace App\Models;

use App\Enums\BackOfficeRole;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'back_office_session_version'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            // Factories may mark legacy rows whose emails already differ only by case.
            if (! array_key_exists('email_normalized', $user->getAttributes())) {
                $user->email_normalized = self::normalizeEmail($user->email);
            }
        });

        static::updating(function (User $user): void {
            if (! $user->isDirty('email')) {
                return;
            }

            $normalized = self::normalizeEmail($user->email);
            if ($normalized !== self::normalizeEmail($user->getOriginal('email'))) {
                $user->email_normalized = $normalized;
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'back_office_role' => BackOfficeRole::class,
            'back_office_suspended_at' => 'datetime',
            'email_verified_at' => 'datetime',
            'must_change_password' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function isBackOfficeSuspended(): bool
    {
        return $this->back_office_suspended_at !== null;
    }

    public function backOfficeDisplayName(): ?string
    {
        $name = trim((string) $this->name);
        $username = trim((string) $this->username);

        return $name !== '' ? $name : ($username !== '' ? $username : null);
    }

    public static function normalizeEmail(?string $email): ?string
    {
        $email = trim((string) $email);

        return $email === '' ? null : Str::lower($email);
    }

    public static function emailInUse(string $email, ?int $ignoreUserId = null): bool
    {
        $query = static::query();
        $lower = self::lowerEmailFunction($query);

        return $query
            ->when($ignoreUserId !== null, fn (Builder $query) => $query->whereKeyNot($ignoreUserId))
            ->whereRaw("{$lower}(email) = {$lower}(?)", [$email])
            ->exists();
    }

    #[Scope]
    protected function whereLoginEmail(Builder $query, string $email): Builder
    {
        $lower = self::lowerEmailFunction($query);

        // Accept a different spelling only when it identifies a single account.
        $matchingAccount = $query->getModel()->newQuery()
            ->selectRaw('CASE WHEN COUNT(*) = 1 THEN MIN(id) END')
            ->whereRaw("{$lower}(email) = {$lower}(?)", [$email]);

        return $query->where(fn (Builder $query) => $query->where('email', $email)
            ->orWhere('id', $matchingAccount));
    }

    private static function lowerEmailFunction(Builder $query): string
    {
        $connection = $query->getConnection();

        if ($connection->getDriverName() === 'sqlite') {
            // SQLite's built-in LOWER only handles ASCII.
            $connection->getReadPdo()->sqliteCreateFunction(
                'login_email_lower',
                static fn (?string $value): ?string => $value === null ? null : Str::lower($value),
                1,
            );

            return 'login_email_lower';
        }

        return 'LOWER';
    }

    #[Scope]
    protected function createdInLastSevenDays(Builder $query, CarbonImmutable $today): Builder
    {
        return $query->where('created_at', '>=', $today->subDays(6)->utc())
            ->where('created_at', '<', $today->addDay()->utc());
    }
}
