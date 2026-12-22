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
