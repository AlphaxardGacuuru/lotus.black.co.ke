<?php

namespace Tests\Feature\Businesses;

use App\Models\Business;
use App\Models\Treatment;
use App\Models\TreatmentCategory;
use App\Models\User;
use App\Models\UserBusiness;
use Database\Seeders\RoleSeeder;

/**
 * Builds business owners, their businesses, menus and staff, and the Super
 * Admin for the feature tests.
 */
trait CreatesBusinesses
{
    protected function owner(): User
    {
        return User::factory()
            ->create();
    }

    protected function superAdmin(): User
    {
        $this->seed(RoleSeeder::class);

        return tap(User::factory()->create())
            ->assignRole('Super Admin');
    }

    protected function businessFor(User $owner, array $attributes = []): Business
    {
        return Business::factory()
            ->create([
                'user_id' => $owner->id,
                ...$attributes,
            ]);
    }

    protected function treatmentFor(Business $business, array $attributes = []): Treatment
    {
        return Treatment::factory()
            ->create([
                'business_id' => $business->id,
                ...$attributes,
            ]);
    }

    protected function treatmentCategoryFor(Business $business, array $attributes = []): TreatmentCategory
    {
        return TreatmentCategory::factory()
            ->create([
                'business_id' => $business->id,
                ...$attributes,
            ]);
    }

    protected function staffOn(Business $business): User
    {
        $staff = User::factory()
            ->create();

        UserBusiness::query()
            ->forceCreate([
                'user_id' => $staff->id,
                'business_id' => $business->id,
            ]);

        return $staff;
    }

    /**
     * A specialist on the business, working its hours unless given their own.
     *
     * @param  array<string, array{open: string, close: string}|null>|null  $workingHours
     */
    protected function specialistOn(Business $business, string $name = 'Wanjiru Kamau', ?array $workingHours = null): UserBusiness
    {
        return UserBusiness::factory()
            ->specialist($workingHours)
            ->for(User::factory()->state(['name' => $name]))
            ->create(['business_id' => $business->id]);
    }
}
