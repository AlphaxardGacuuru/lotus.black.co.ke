<?php

namespace Tests\Feature\Staff;

use App\Models\UserBusiness;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Businesses\CreatesBusinesses;
use Tests\TestCase;

class StaffIndexTest extends TestCase
{
    use CreatesBusinesses, RefreshDatabase;

    public function test_all_businesses_lists_staff_on_every_business_the_user_manages(): void
    {
        $owner = $this->owner();
        $first = $this->staffOn($this->businessFor($owner));
        $second = $this->staffOn($this->businessFor($owner));
        $this->staffOn($this->businessFor($this->owner()));

        $staffUserIds = $this->actingAs($owner, 'sanctum')
            ->getJson('/api/staff?businessId=All')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->json('data.*.userId');

        $this->assertEqualsCanonicalizing([$first->id, $second->id], $staffUserIds);
    }

    public function test_picking_a_business_lists_only_its_staff(): void
    {
        $owner = $this->owner();
        $business = $this->businessFor($owner);
        $staff = $this->staffOn($business);
        $this->staffOn($this->businessFor($owner));

        $this->actingAs($owner, 'sanctum')
            ->getJson("/api/staff?businessId={$business->id}")
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.userId', $staff->id);
    }

    public function test_an_owner_adds_staff_to_their_business(): void
    {
        $owner = $this->owner();
        $business = $this->businessFor($owner);

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/staff', [
                'name' => 'Otieno Cook',
                'email' => 'otieno@example.com',
                'phone' => '0711111111',
                'gender' => 'male',
                'businessId' => $business->id,
            ])
            ->assertOk();

        $this->assertDatabaseHas('user_businesses', [
            'business_id' => $business->id,
            'type' => 'staff',
        ]);
    }

    public function test_nobody_adds_staff_to_another_owners_business(): void
    {
        $business = $this->businessFor($this->owner());

        $this->actingAs($this->owner(), 'sanctum')
            ->postJson('/api/staff', [
                'name' => 'Intruder',
                'email' => 'intruder@example.com',
                'phone' => '0722222222',
                'gender' => 'male',
                'businessId' => $business->id,
            ])
            ->assertUnprocessable();

        $this->assertDatabaseCount('user_businesses', 0);
    }

    public function test_another_owners_staff_cannot_be_seen_changed_or_removed(): void
    {
        $this->staffOn($this->businessFor($this->owner()));

        $staff = UserBusiness::query()
            ->firstOrFail();

        $stranger = $this->owner();

        $this->actingAs($stranger, 'sanctum')
            ->getJson("/api/staff/{$staff->id}")
            ->assertNotFound();

        $this->actingAs($stranger, 'sanctum')
            ->putJson("/api/staff/{$staff->id}", ['name' => 'Renamed'])
            ->assertNotFound();

        $this->actingAs($stranger, 'sanctum')
            ->deleteJson("/api/staff/{$staff->id}")
            ->assertNotFound();

        $this->assertModelExists($staff);
    }
}
