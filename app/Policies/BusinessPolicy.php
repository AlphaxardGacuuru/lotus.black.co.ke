<?php

namespace App\Policies;

use App\Models\Business;
use App\Models\User;

/**
 * Owners and their staff (user_businesses) manage a business; only the owner
 * deletes it. The Super Admin may do anything.
 */
class BusinessPolicy
{
    public function before(User $user): ?bool
    {
        return $user->isSuperAdmin() ? true : null;
    }

    public function view(User $user, Business $business): bool
    {
        return $business->isManagedBy($user);
    }

    public function update(User $user, Business $business): bool
    {
        return $business->isManagedBy($user);
    }

    public function delete(User $user, Business $business): bool
    {
        return $business->user_id === $user->id;
    }
}
