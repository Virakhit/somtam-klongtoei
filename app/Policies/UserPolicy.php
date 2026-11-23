<?php

namespace App\Policies;

use App\Enums\BackOfficeRole;
use App\Models\User;

class UserPolicy
{
    /** @return list<BackOfficeRole> */
    public function backOfficeAccountRoles(User $user): array
    {
        if ($user->isBackOfficeSuspended()) {
            return [];
        }

        return match ($user->back_office_role) {
            BackOfficeRole::Admin => BackOfficeRole::cases(),
            BackOfficeRole::Shop => [BackOfficeRole::Employee],
            default => [],
        };
    }

    public function viewBackOfficeAccounts(User $user): bool
    {
        return $this->backOfficeAccountRoles($user) !== [];
    }

    public function manageBackOfficeAccount(User $user, User $account): bool
    {
        return in_array($account->back_office_role, $this->backOfficeAccountRoles($user), true);
    }
}
