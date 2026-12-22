<?php

namespace Tests\Feature\Staff;

use App\Models\UserBusiness;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Businesses\CreatesBusinesses;
use Tests\TestCase;

/**
 * Staff booked for treatments: whether they're a specialist, which treatments
 * they do, their working hours and their time off.
 */
class SpecialistTest extends TestCase
{
    use CreatesBusinesses, RefreshDatabase;

    public function test_an_owner_adds_a_specialist_with_their_treatments_and_hours(): void
    {
        $owner = $this->owner();
        $business = $this->businessFor($owner);
        $massage = $this->treatmentFor($business);
        $foreign = $this->treatmentFor($this->businessFor($this->owner()));

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/staff', [
                'name' => 'Wanjiru Kamau',
                'email' => 'wanjiru@example.com',
                'phone' => '0711111111',
                'gender' => 'female',
                'businessId' => $business->id,
                'isSpecialist' => true,
                'treatmentIds' => [$massage->id, $foreign->id],
                'workingHours' => [
                    'mon' => ['open' => '09:00', 'close' => '17:00'],
                    'tue' => null,
                ],
            ])
            ->assertOk();

        $specialist = UserBusiness::query()
            ->where('business_id', $business->id)
            ->sole();

        $this->assertTrue($specialist->is_specialist);
        $this->assertSame(['open' => '09:00', 'close' => '17:00'], $specialist->working_hours['mon']);
        $this->assertNull($specialist->working_hours['sun']);

        // Only their own business's treatments are kept.
        $this->assertSame([$massage->id], $specialist->treatments->modelKeys());

        $this->actingAs($owner, 'sanctum')
            ->getJson("/api/staff/{$specialist->id}")
            ->assertOk()
            ->assertJsonPath('data.isSpecialist', true)
            ->assertJsonPath('data.treatmentIds', [$massage->id])
            ->assertJsonPath('data.workingHours.mon.open', '09:00');
    }

    public function test_working_hours_are_checked(): void
    {
        $owner = $this->owner();
        $specialist = $this->specialistOn($this->businessFor($owner));

        $this->actingAs($owner, 'sanctum')
            ->putJson("/api/staff/{$specialist->id}", [
                'workingHours' => ['mon' => ['open' => '9am', 'close' => '09:00']],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['workingHours.mon.open']);
    }

    public function test_the_business_hours_are_used_until_a_specialist_has_their_own(): void
    {
        $owner = $this->owner();
        $specialist = $this->specialistOn($this->businessFor($owner), 'Wanjiru', ['mon' => ['open' => '10:00', 'close' => '14:00']]);

        $this->actingAs($owner, 'sanctum')
            ->putJson("/api/staff/{$specialist->id}", ['workingHours' => null, 'treatmentIds' => []])
            ->assertOk();

        $this->assertNull($specialist->refresh()->working_hours);
        $this->assertSame(['open' => '08:00', 'close' => '20:00'], $specialist->hoursOn(now()));
    }

    public function test_staff_lists_can_show_only_specialists(): void
    {
        $owner = $this->owner();
        $business = $this->businessFor($owner);
        $specialist = $this->specialistOn($business);
        $this->staffOn($business);

        $this->actingAs($owner, 'sanctum')
            ->getJson("/api/staff?businessId={$business->id}&isSpecialist=1")
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $specialist->id);
    }

    public function test_an_owner_adds_and_removes_time_off(): void
    {
        $owner = $this->owner();
        $specialist = $this->specialistOn($this->businessFor($owner));

        $id = $this->actingAs($owner, 'sanctum')
            ->postJson("/api/staff/{$specialist->id}/time-offs", [
                'startsAt' => now()->addDay()->startOfDay()->toIso8601String(),
                'endsAt' => now()->addDays(3)->startOfDay()->toIso8601String(),
                'reason' => 'Leave',
            ])
            ->assertOk()
            ->assertJsonPath('data.reason', 'Leave')
            ->json('data.id');

        $this->actingAs($owner, 'sanctum')
            ->getJson("/api/staff/{$specialist->id}/time-offs")
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->actingAs($owner, 'sanctum')
            ->deleteJson("/api/staff/{$specialist->id}/time-offs/{$id}")
            ->assertOk();

        $this->assertDatabaseCount('specialist_time_offs', 0);
    }

    public function test_time_off_must_end_after_it_starts(): void
    {
        $owner = $this->owner();
        $specialist = $this->specialistOn($this->businessFor($owner));

        $this->actingAs($owner, 'sanctum')
            ->postJson("/api/staff/{$specialist->id}/time-offs", [
                'startsAt' => now()->addDays(2)->toIso8601String(),
                'endsAt' => now()->addDay()->toIso8601String(),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['endsAt']);
    }

    public function test_another_owners_specialist_is_off_limits(): void
    {
        $specialist = $this->specialistOn($this->businessFor($this->owner()));

        $this->actingAs($this->owner(), 'sanctum')
            ->getJson("/api/staff/{$specialist->id}/time-offs")
            ->assertNotFound();

        $this->actingAs($this->owner(), 'sanctum')
            ->postJson("/api/staff/{$specialist->id}/time-offs", [
                'startsAt' => now()->addDay()->toIso8601String(),
                'endsAt' => now()->addDays(2)->toIso8601String(),
            ])
            ->assertNotFound();
    }
}
