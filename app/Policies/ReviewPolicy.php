<?php

namespace App\Policies;

use App\Models\Review;
use App\Models\User;

class ReviewPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAny(['access-shop', 'access-admin', 'access-employee']);
    }

    public function reply(User $user, Review $review): bool
    {
        return $user->canAny(['access-shop', 'access-admin']);
    }
}
