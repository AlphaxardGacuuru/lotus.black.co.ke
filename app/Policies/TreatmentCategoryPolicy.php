<?php

namespace App\Policies;

use App\Models\TreatmentCategory;
use App\Models\User;

/**
 * Whoever manages the category's business manages it. The Super Admin may
 * do anything.
 */
class TreatmentCategoryPolicy
{
    public function before(User $user): ?bool
    {
        return $user->isSuperAdmin() ? true : null;
    }

    public function update(User $user, TreatmentCategory $treatmentCategory): bool
    {
        return $treatmentCategory->business->isManagedBy($user);
    }

    public function delete(User $user, TreatmentCategory $treatmentCategory): bool
    {
        return $treatmentCategory->business->isManagedBy($user);
    }
}
