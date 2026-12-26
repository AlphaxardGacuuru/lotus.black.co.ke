<?php

namespace Tests\Feature\Businesses;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TreatmentTest extends TestCase
{
    use CreatesBusinesses, RefreshDatabase;

    public function test_an_owner_adds_an_item_to_their_menu(): void
    {
        $owner = $this->owner();
        $business = $this->businessFor($owner);

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/treatments', [
                'businessId' => $business->id,
                'name' => 'Pilau',
                'category' => '  meals ',
                'price' => 250,
                'durationMinutes' => 60,
            ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Pilau')
            ->assertJsonPath('data.category', 'Meals')
            ->assertJsonPath('data.price', 250)
            ->assertJsonPath('data.isAvailable', true);
    }

    public function test_an_owner_picks_which_specialists_do_a_service(): void
    {
        $owner = $this->owner();
        $business = $this->businessFor($owner);
        $wanjiru = $this->specialistOn($business, 'Wanjiru Kamau');
        $akinyi = $this->specialistOn($business, 'Akinyi Wambui');
        $elsewhere = $this->specialistOn($this->businessFor($this->owner()));

        $id = $this->actingAs($owner, 'sanctum')
            ->postJson('/api/treatments', [
                'businessId' => $business->id,
                'name' => 'Four-hand massage',
                'price' => 6000,
                'durationMinutes' => 60,
                'specialistIds' => [$wanjiru->id, $elsewhere->id],
            ])
            ->assertCreated()
            ->assertJsonPath('data.specialistIds', [$wanjiru->id])
            ->json('data.id');

        $this->putJson("/api/treatments/{$id}", ['specialistIds' => [$akinyi->id]])
            ->assertOk()
            ->assertJsonPath('data.specialistIds', [$akinyi->id]);

        // The staff form sees the same link.
        $this->assertSame([$id], $akinyi->treatments()->pluck('treatments.id')->all());
        $this->assertSame([], $wanjiru->treatments()->pluck('treatments.id')->all());

        // Nobody linked: any specialist does it.
        $this->putJson("/api/treatments/{$id}", ['specialistIds' => []])
            ->assertOk()
            ->assertJsonPath('data.specialistIds', []);
    }

    public function test_a_service_for_several_specialists_needs_that_many_ticked(): void
    {
        $owner = $this->owner();
        $business = $this->businessFor($owner);
        $wanjiru = $this->specialistOn($business, 'Wanjiru Kamau');
        $akinyi = $this->specialistOn($business, 'Akinyi Wambui');

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/treatments', [
                'businessId' => $business->id,
                'name' => 'Four-hand massage',
                'price' => 6000,
                'durationMinutes' => 60,
                'specialistsRequired' => 4,
                'specialistIds' => [$wanjiru->id, $akinyi->id],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['specialistIds' => 'It takes 4 specialists at once. Tick at least 4, or none so any specialist can do it.']);

        $id = $this->postJson('/api/treatments', [
            'businessId' => $business->id,
            'name' => 'Four-hand massage',
            'price' => 6000,
            'durationMinutes' => 60,
            'specialistsRequired' => 2,
            'specialistIds' => [$wanjiru->id, $akinyi->id],
        ])
            ->assertCreated()
            ->assertJsonPath('data.specialistsRequired', 2)
            ->json('data.id');

        // Raising it past who's ticked is turned away too.
        $this->putJson("/api/treatments/{$id}", ['specialistsRequired' => 3])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['specialistIds']);
    }

    public function test_an_item_needs_a_name_and_a_price(): void
    {
        $owner = $this->owner();
        $business = $this->businessFor($owner);

        $this->actingAs($owner, 'sanctum')
            ->postJson('/api/treatments', ['businessId' => $business->id, 'price' => -1])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'price']);
    }

    public function test_nobody_adds_to_another_owners_menu(): void
    {
        $business = $this->businessFor($this->owner());

        $this->actingAs($this->owner(), 'sanctum')
            ->postJson('/api/treatments', [
                'businessId' => $business->id,
                'name' => 'Chapati',
                'price' => 20,
                'durationMinutes' => 60,
            ])
            ->assertForbidden();
    }

    public function test_the_menu_lists_only_the_users_businesses(): void
    {
        $owner = $this->owner();
        $business = $this->businessFor($owner);
        $this->treatmentFor($business, ['name' => 'Mine']);
        $this->treatmentFor($this->businessFor($this->owner()), ['name' => 'Theirs']);

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/treatments')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Mine');
    }

    public function test_staff_mark_an_item_sold_out(): void
    {
        $business = $this->businessFor($this->owner());
        $item = $this->treatmentFor($business);

        $this->actingAs($this->staffOn($business), 'sanctum')
            ->putJson("/api/treatments/{$item->id}", ['isAvailable' => false])
            ->assertOk()
            ->assertJsonPath('data.isAvailable', false);

        $this->assertFalse($item
            ->refresh()
            ->is_available);
    }

    public function test_another_owner_cannot_change_or_remove_an_item(): void
    {
        $item = $this->treatmentFor($this->businessFor($this->owner()));
        $stranger = $this->owner();

        $this->actingAs($stranger, 'sanctum')
            ->putJson("/api/treatments/{$item->id}", ['price' => 1])
            ->assertForbidden();

        $this->actingAs($stranger, 'sanctum')
            ->deleteJson("/api/treatments/{$item->id}")
            ->assertForbidden();
    }

    public function test_removing_an_item_keeps_it_on_past_bookings(): void
    {
        $owner = $this->owner();
        $business = $this->businessFor($owner);
        $item = $this->treatmentFor($business, ['name' => 'Hot stone massage', 'price' => 4000]);
        $this->specialistOn($business);

        $booking = $this
            ->actingAs($this->owner(), 'sanctum')
            ->postJson("/api/public/businesses/{$business->id}/bookings", [
                'customerPhone' => '0712345678',
                'paymentMethod' => 'cash',
                'startsAt' => now()->addDay()->setTime(10, 0)->toIso8601String(),
                'treatmentIds' => [$item->id],
                'terms' => true,
            ])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($owner, 'sanctum')
            ->deleteJson("/api/treatments/{$item->id}")
            ->assertOk();

        $this->assertDatabaseHas('booking_treatments', [
            'booking_id' => $booking,
            'treatment_id' => null,
            'name' => 'Hot stone massage',
        ]);
    }
}
