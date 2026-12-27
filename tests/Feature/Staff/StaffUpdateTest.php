<?php

namespace Tests\Feature\Staff;

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Businesses\CreatesBusinesses;
use Tests\TestCase;

/**
 * Saving the edit staff form, which sends every field back, unchanged ones
 * included.
 */
class StaffUpdateTest extends TestCase
{
    use CreatesBusinesses, RefreshDatabase;

    public function test_staff_save_with_their_own_email_and_phone(): void
    {
        $owner = $this->owner();
        $specialist = $this->specialistOn($this->businessFor($owner));
        $specialist->user
            ->forceFill(['phone' => '0711111111'])
            ->save();

        $this->actingAs($owner, 'sanctum')
            ->putJson("/api/staff/{$specialist->id}", [
                'name' => 'Wanjiru Njoroge',
                'email' => $specialist->user->email,
                'phone' => '0711111111',
                'gender' => 'female',
                'businessId' => $specialist->business_id,
            ])
            ->assertOk();

        $this->assertSame('Wanjiru Njoroge', $specialist->user->fresh()->name);
    }

    public function test_another_users_email_and_phone_are_taken(): void
    {
        $owner = $this->owner();
        $specialist = $this->specialistOn($this->businessFor($owner));
        $other = User::factory()->create(['phone' => '0722222222']);

        $this->actingAs($owner, 'sanctum')
            ->putJson("/api/staff/{$specialist->id}", [
                'email' => $other->email,
                'phone' => '0722222222',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'phone']);
    }

    public function test_every_role_can_be_unticked(): void
    {
        $this->seed(RoleSeeder::class);

        $owner = $this->owner();
        $specialist = $this->specialistOn($this->businessFor($owner));
        $specialist->syncRoles(['Receptionist']);

        $this->actingAs($owner, 'sanctum')
            ->putJson("/api/staff/{$specialist->id}", ['userRoles' => []])
            ->assertOk();

        $this->assertEmpty($specialist->fresh()->getRoleNames());
    }

    public function test_roles_are_saved_by_uuid(): void
    {
        $this->seed(RoleSeeder::class);

        $owner = $this->owner();
        $specialist = $this->specialistOn($this->businessFor($owner));

        $this->actingAs($owner, 'sanctum')
            ->putJson("/api/staff/{$specialist->id}", [
                'userRoles' => [Role::query()
                    ->where('name', 'Receptionist')
                    ->value('uuid')],
            ])
            ->assertOk();

        $this->assertSame(['Receptionist'], $specialist->fresh()->getRoleNames()->all());
    }
}
