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

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token', 'back_office_session_version'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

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

    #[Scope]
    protected function createdInLastSevenDays(Builder $query, CarbonImmutable $today): Builder
    {
        return $query->where('created_at', '>=', $today->subDays(6)->utc())
            ->where('created_at', '<', $today->addDay()->utc());
    }
}
