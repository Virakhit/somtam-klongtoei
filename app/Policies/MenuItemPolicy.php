<?php

namespace App\Policies;

use App\Enums\BackOfficeRole;
use App\Models\MenuItem;
use App\Models\User;

class MenuItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->back_office_role !== null;
    }

    public function create(User $user): bool
    {
        return in_array($user->back_office_role, [BackOfficeRole::Shop, BackOfficeRole::Admin], true);
    }

    public function update(User $user, MenuItem $menuItem): bool
    {
        return ! $menuItem->trashed() && $this->create($user);
    }

    public function delete(User $user, MenuItem $menuItem): bool
    {
        return $this->update($user, $menuItem);
    }

    public function changeAvailability(User $user, MenuItem $menuItem): bool
    {
        return ! $menuItem->trashed() && $this->viewAny($user);
    }
}
