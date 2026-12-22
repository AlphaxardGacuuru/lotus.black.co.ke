<?php

namespace Tests\Feature\Businesses;

use App\Models\Business;
use App\Models\UserBusiness;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessTest extends TestCase
{
    use CreatesBusinesses, RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'Serenity Spa',
            'location' => 'Westlands, The Mall, 2nd floor',
            'phone' => '0712345678',
            'description' => 'Massages, facials and nails.',
            'offersHomeVisits' => true,
            'homeVisitFee' => 1000,
            'homeVisitTravelMinutes' => 45,
            'specialistSelection' => 'assigned',
            'cancellationPolicy' => 'Late cancellations pay half.',
            'cancellationNoticeHours' => 12,
            ...$overrides,
        ];
    }

    public function test_guests_cannot_list_businesses(): void
    {
        $this->getJson('/api/businesses')
            ->assertUnauthorized();
    }

    public function test_an_owner_creates_a_business_with_a_public_link(): void
    {
        $owner = $this->owner();

        $response = $this->actingAs($owner, 'sanctum')
            ->postJson('/api/businesses', $this->payload())
            ->assertCreated()
            ->assertJsonPath('data.name', 'Serenity Spa')
            ->assertJsonPath('data.slug', 'serenity-spa')
            ->assertJsonPath('data.offersOnSite', true)
            ->assertJsonPath('data.offersHomeVisits', true)
            ->assertJsonPath('data.homeVisitFee', 1000)
            ->assertJsonPath('data.homeVisitTravelMinutes', 45)
            ->assertJsonPath('data.specialistSelection', 'assigned')
            ->assertJsonPath('data.cancellationPolicy', 'Late cancellations pay half.')
            ->assertJsonPath('data.cancellationNoticeHours', 12)
            ->assertJsonPath('data.isOpen', true);

        $response->assertJsonPath('data.url', url('/customer/businesses/' . $response->json('data.id')));

        $this->assertDatabaseHas('businesses', [
            'user_id' => $owner->id,
            'slug' => 'serenity-spa',
        ]);
    }

    public function test_businesses_with_the_same_name_get_different_links(): void
    {
        $this->businessFor($this->owner(), ['name' => 'Tamu Bites']);
        $this->businessFor($this->owner(), ['name' => 'Tamu Bites']);

        $this->assertEqualsCanonicalizing(
            ['tamu-bites', 'tamu-bites-2'],
            Business::query()
                ->pluck('slug')
                ->all()
        );
    }

    public function test_a_new_business_needs_a_name_location_and_phone(): void
    {
        $this->actingAs($this->owner(), 'sanctum')
            ->postJson('/api/businesses', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'location', 'phone']);
    }

    public function test_an_owner_lists_only_their_own_and_assigned_businesses(): void
    {
        $owner = $this->owner();
        $this->businessFor($owner, ['name' => 'Own']);

        $other = $this->owner();
        $assigned = $this->businessFor($other, ['name' => 'Assigned']);
        $this->businessFor($other, ['name' => 'Foreign']);

        UserBusiness::query()
            ->forceCreate([
                'user_id' => $owner->id,
                'business_id' => $assigned->id,
            ]);

        $names = $this->actingAs($owner, 'sanctum')
            ->getJson('/api/businesses')
            ->assertOk()
            ->json('data.*.name');

        $this->assertEqualsCanonicalizing(['Own', 'Assigned'], $names);
    }

    public function test_client_supplied_business_ids_cannot_widen_the_list(): void
    {
        $owner = $this->owner();
        $this->businessFor($owner, ['name' => 'Own']);
        $foreign = $this->businessFor($this->owner(), ['name' => 'Foreign']);

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/businesses?businessId=' . $foreign->id)
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/businesses?idAndName=1&businessId=All')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Own');
    }

    public function test_staff_can_update_but_not_delete_the_business(): void
    {
        $business = $this->businessFor($this->owner());
        $staff = $this->staffOn($business);

        $this->actingAs($staff, 'sanctum')
            ->putJson("/api/businesses/{$business->id}", ['isOpen' => false])
            ->assertOk()
            ->assertJsonPath('data.isOpen', false);

        $this->actingAs($staff, 'sanctum')
            ->deleteJson("/api/businesses/{$business->id}")
            ->assertForbidden();
    }

    public function test_a_business_offers_the_business_home_visits_or_both_but_never_neither(): void
    {
        $owner = $this->owner();
        $business = $this->businessFor($owner);

        $this->actingAs($owner, 'sanctum')
            ->putJson("/api/businesses/{$business->id}", ['offersHomeVisits' => true])
            ->assertOk()
            ->assertJsonPath('data.offersOnSite', true)
            ->assertJsonPath('data.offersHomeVisits', true);

        $this->actingAs($owner, 'sanctum')
            ->putJson("/api/businesses/{$business->id}", ['offersOnSite' => false])
            ->assertOk()
            ->assertJsonPath('data.offersOnSite', false)
            ->assertJsonPath('data.offersHomeVisits', true);

        $this->actingAs($owner, 'sanctum')
            ->putJson("/api/businesses/{$business->id}", ['offersHomeVisits' => false])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['offersOnSite' => 'Offer bookings at your premises, home visits or both.']);
    }

    public function test_the_booking_settings_are_checked(): void
    {
        $owner = $this->owner();
        $business = $this->businessFor($owner);

        $this->actingAs($owner, 'sanctum')
            ->putJson("/api/businesses/{$business->id}", [
                'specialistSelection' => 'random',
                'cancellationNoticeHours' => -1,
                'homeVisitTravelMinutes' => 1000,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['specialistSelection', 'cancellationNoticeHours', 'homeVisitTravelMinutes']);
    }

    public function test_renaming_a_business_changes_its_link(): void
    {
        $owner = $this->owner();
        $business = $this->businessFor($owner, ['name' => 'Old Name']);

        $this->actingAs($owner, 'sanctum')
            ->putJson("/api/businesses/{$business->id}", ['name' => 'New Name'])
            ->assertOk()
            ->assertJsonPath('data.slug', 'new-name');
    }

    public function test_another_owners_business_is_off_limits(): void
    {
        $business = $this->businessFor($this->owner());
        $stranger = $this->owner();

        $this->actingAs($stranger, 'sanctum')
            ->getJson("/api/businesses/{$business->id}")
            ->assertForbidden();

        $this->actingAs($stranger, 'sanctum')
            ->putJson("/api/businesses/{$business->id}", ['name' => 'Mine now'])
            ->assertForbidden();

        $this->actingAs($stranger, 'sanctum')
            ->deleteJson("/api/businesses/{$business->id}")
            ->assertForbidden();
    }

    public function test_the_owner_deletes_their_business(): void
    {
        $owner = $this->owner();
        $business = $this->businessFor($owner);

        $this->actingAs($owner, 'sanctum')
            ->deleteJson("/api/businesses/{$business->id}")
            ->assertOk();

        $this->assertModelMissing($business);
    }

    public function test_the_super_admin_sees_every_business_outside_the_admin_portal(): void
    {
        $this->businessFor($this->owner());
        $this->businessFor($this->owner());

        $superAdmin = $this->superAdmin();

        $this->actingAs($superAdmin, 'sanctum')
            ->getJson('/api/businesses', ['X-Portal' => 'super'])
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->actingAs($superAdmin, 'sanctum')
            ->getJson('/api/businesses', ['X-Portal' => 'admin'])
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }
}
