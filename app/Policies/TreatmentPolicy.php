<?php

namespace App\Policies;

use App\Models\Treatment;
use App\Models\User;

/**
 * Whoever manages the item's business manages its menu. The Super Admin may
 * do anything.
 */
class TreatmentPolicy
{
    public function before(User $user): ?bool
    {
        return $user->isSuperAdmin() ? true : null;
    }

    public function view(User $user, Treatment $treatment): bool
    {
        return $treatment->business->isManagedBy($user);
    }

    public function update(User $user, Treatment $treatment): bool
    {
        return $treatment->business->isManagedBy($user);
    }

    public function delete(User $user, Treatment $treatment): bool
    {
        return $treatment->business->isManagedBy($user);
    }
}
