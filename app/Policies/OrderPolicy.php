<?php

namespace App\Policies;

use App\Enums\BackOfficeRole;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->back_office_role instanceof BackOfficeRole;
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function cancel(User $user): bool
    {
        return in_array($user->back_office_role, [BackOfficeRole::Shop, BackOfficeRole::Admin], true);
    }
}
