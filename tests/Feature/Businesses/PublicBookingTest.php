<?php

namespace Tests\Feature\Businesses;

use App\Events\BookingCreatedEvent;
use App\Models\Booking;
use App\Models\Setting;
use App\Models\Business;
use App\Models\Treatment;
use App\Models\User;
use App\Models\UserBusiness;
use App\Notifications\BookingCancelledByCustomerNotification;
use App\Notifications\BookingPlacedNotification;
use App\Notifications\NewBookingNotification;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Anyone sees a business's treatments and when it's free, and follows a booking
 * by its id. Signed-in customers book a time with their phone (and address,
 * for a home visit), and cancel up to the business's notice period.
 */
class PublicBookingTest extends TestCase
{
    use CreatesBusinesses, RefreshDatabase;

    private Business $business;

    private Treatment $massage;

    private Treatment $facial;

    private UserBusiness $wanjiru;

    private User $customer;

    /**
     * Tomorrow at 10:00, the time most tests book.
     */
    private CarbonImmutable $tomorrowAtTen;

    protected function setUp(): void
    {
        parent::setUp();

        // A Monday morning in Nairobi.
        $this->travelTo(CarbonImmutable::parse('2027-01-04 08:00', 'Africa/Nairobi'));
        $this->tomorrowAtTen = CarbonImmutable::parse('2027-01-05 10:00', 'Africa/Nairobi');

        $this->business = $this->businessFor($this->owner(), [
            'name' => 'Serenity Spa',
            'location' => 'Westlands',
            'home_visit_fee' => 1000,
            'cancellation_notice_hours' => 24,
            'cancellation_policy' => 'Late cancellations pay half.',
        ]);
        $this->massage = $this->treatmentFor($this->business, ['name' => 'Deep tissue massage', 'price' => 3500, 'duration_minutes' => 60]);
        $this->facial = $this->treatmentFor($this->business, ['name' => 'Signature facial', 'price' => 2500, 'duration_minutes' => 30]);
        $this->wanjiru = $this->specialistOn($this->business, 'Wanjiru Kamau');

        // Signed in with Google: a name and email, but no phone yet.
        $this->customer = User::factory()->create([
            'name' => 'Akinyi Otieno',
            'email' => 'akinyi@example.com',
            'phone' => null,
        ]);

        $this->actingAs($this->customer, 'sanctum');
    }

    /**
     * @return array<string, mixed>
     */
    private function booking(array $overrides = []): array
    {
        return [
            'customerPhone' => '0712 345 678',
            'notes' => 'Sore shoulders',
            'paymentMethod' => 'mpesa',
            'startsAt' => $this->tomorrowAtTen->toIso8601String(),
            'treatmentIds' => [$this->massage->id, $this->facial->id],
            'terms' => true,
            ...$overrides,
        ];
    }

    private function book(array $overrides = []): TestResponse
    {
        return $this->postJson('/api/public/businesses/serenity-spa/bookings', $this->booking($overrides));
    }

    public function test_anyone_sees_the_businesses_available_treatments_and_specialists(): void
    {
        $this->treatmentFor($this->business, ['name' => 'Switched off', 'is_available' => false]);

        $response = $this
            ->getJson('/api/public/businesses/serenity-spa')
            ->assertOk()
            ->assertJsonPath('data.name', 'Serenity Spa')
            ->assertJsonPath('data.specialistSelection', 'customer')
            ->assertJsonPath('data.cancellationPolicy', 'Late cancellations pay half.')
            ->assertJsonPath('data.cancellationNoticeHours', 24)
            ->assertJsonPath('data.specialists.0.name', 'Wanjiru Kamau')
            ->assertJsonMissingPath('data.userId');

        $this->assertEqualsCanonicalizing(['Deep tissue massage', 'Signature facial'], $response->json('data.treatments.*.name'));
        $this->assertEqualsCanonicalizing([60, 30], $response->json('data.treatments.*.durationMinutes'));
    }

    public function test_specialists_are_hidden_when_the_business_assigns_them(): void
    {
        $this->business
            ->forceFill(['specialist_selection' => Business::SPECIALIST_ASSIGNED])
            ->save();

        $this->getJson('/api/public/businesses/serenity-spa')
            ->assertOk()
            ->assertJsonPath('data.specialistSelection', 'assigned')
            ->assertJsonPath('data.specialists', []);
    }

    public function test_a_business_is_linked_by_its_id_or_its_slug(): void
    {
        $this
            ->getJson("/api/public/businesses/{$this->business->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $this->business->id);

        $this
            ->getJson('/api/public/businesses/serenity-spa')
            ->assertOk()
            ->assertJsonPath('data.id', $this->business->id);
    }

    public function test_anyone_sees_every_business_open_ones_first(): void
    {
        $this->businessFor($this->owner(), ['name' => 'Amani Spa', 'is_open' => false]);
        $this->businessFor($this->owner(), ['name' => 'Zuri Spa', 'is_open' => true]);
        $this->treatmentFor($this->business, ['name' => 'Switched off', 'is_available' => false]);

        $this
            ->getJson('/api/public/businesses')
            ->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.name', 'Serenity Spa')
            ->assertJsonPath('data.0.treatmentsCount', 2)
            ->assertJsonPath('data.1.name', 'Zuri Spa')
            ->assertJsonPath('data.2.name', 'Amani Spa')
            ->assertJsonPath('data.2.isOpen', false)
            ->assertJsonMissingPath('data.0.userId');

        $this
            ->getJson('/api/public/businesses?search=zuri')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_an_unknown_business_is_not_found(): void
    {
        $this->getJson('/api/public/businesses/nowhere')
            ->assertNotFound();
    }

    public function test_anyone_sees_the_free_times_for_the_treatments(): void
    {
        $slots = $this
            ->getJson('/api/public/businesses/serenity-spa/availability?' . http_build_query([
                'date' => '2027-01-05',
                'treatmentIds' => [$this->massage->id, $this->facial->id],
            ]))
            ->assertOk()
            ->assertJsonPath('data.durationMinutes', 90)
            ->assertJsonPath('data.specialistsRequired', 1)
            ->json('data.slots.*.time');

        // Open 08:00 to 20:00 by default: the last 90 minutes start at 18:30.
        $this->assertSame('08:00', $slots[0]);
        $this->assertSame('18:30', end($slots));
        $this->assertCount(43, $slots);
    }

    public function test_a_customer_books_a_time(): void
    {
        Notification::fake();

        $response = $this
            ->book()
            ->assertCreated()
            ->assertJsonPath('data.reference', '#0001')
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.visitType', 'on_site')
            ->assertJsonPath('data.startsAt', '2027-01-05T10:00:00+03:00')
            ->assertJsonPath('data.endsAt', '2027-01-05T11:30:00+03:00')
            ->assertJsonPath('data.subtotal', 6000)
            ->assertJsonPath('data.homeVisitFee', 0)
            ->assertJsonPath('data.total', 6000)
            ->assertJsonPath('data.specialists.0.name', 'Wanjiru')
            ->assertJsonCount(2, 'data.treatments');

        $this->assertDatabaseHas('bookings', [
            'id' => $response->json('data.id'),
            'business_id' => $this->business->id,
            'number' => 1,
            'customer_name' => 'Akinyi Otieno',
            'customer_phone' => '0712 345 678',
            'customer_email' => 'akinyi@example.com',
            'visit_type' => 'on_site',
            'address' => null,
            'payment_method' => 'mpesa',
        ]);

        $this->assertDatabaseHas('booking_treatments', [
            'booking_id' => $response->json('data.id'),
            'name' => 'Deep tissue massage',
            'price' => 3500,
            'duration_minutes' => 60,
        ]);

        $this->assertDatabaseHas('booking_specialists', [
            'booking_id' => $response->json('data.id'),
            'user_id' => $this->wanjiru->user_id,
        ]);
    }

    public function test_a_booked_time_is_no_longer_free(): void
    {
        $this->book()
            ->assertCreated();

        $slots = $this
            ->getJson('/api/public/businesses/serenity-spa/availability?' . http_build_query([
                'date' => '2027-01-05',
                'treatmentIds' => [$this->facial->id],
            ]))
            ->json('data.slots.*.time');

        // Wanjiru is busy 10:00 to 11:30, so a 30 minute facial can't start
        // from 09:45 until 11:15.
        $this->assertContains('09:30', $slots);
        $this->assertNotContains('09:45', $slots);
        $this->assertNotContains('11:15', $slots);
        $this->assertContains('11:30', $slots);

        // Booking her for the same time again is turned away.
        $this->book()
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['startsAt' => 'That time is no longer free. Pick another time.']);
    }

    public function test_another_free_specialist_takes_the_next_booking(): void
    {
        $akinyi = $this->specialistOn($this->business, 'Akinyi Wambui');

        // Neither has anything booked, so it goes by name.
        $this->book()
            ->assertCreated()
            ->assertJsonPath('data.specialists.0.name', 'Akinyi');

        $this->book()
            ->assertCreated()
            ->assertJsonPath('data.specialists.0.name', 'Wanjiru');

        $this->assertDatabaseHas('booking_specialists', ['user_id' => $akinyi->user_id]);
        $this->assertDatabaseHas('booking_specialists', ['user_id' => $this->wanjiru->user_id]);
    }

    public function test_a_customer_can_pick_their_specialist(): void
    {
        $akinyi = $this->specialistOn($this->business, 'Akinyi Wambui');

        $this->book(['specialistId' => $akinyi->id])
            ->assertCreated()
            ->assertJsonPath('data.specialists.0.name', 'Akinyi');

        // She's taken then, even though Wanjiru is free.
        $this->book(['specialistId' => $akinyi->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['startsAt' => 'Akinyi Wambui is no longer free then. Pick another time.']);
    }

    public function test_a_picked_specialist_is_ignored_when_the_business_assigns_them(): void
    {
        $akinyi = $this->specialistOn($this->business, 'Akinyi Wambui');
        $this->business
            ->forceFill(['specialist_selection' => Business::SPECIALIST_ASSIGNED])
            ->save();

        $this->book(['specialistId' => $akinyi->id])
            ->assertCreated();

        // Assigned by load and then by name: Akinyi comes before Wanjiru.
        $this->book(['specialistId' => $akinyi->id])
            ->assertCreated()
            ->assertJsonPath('data.specialists.0.name', 'Wanjiru');
    }

    public function test_a_treatment_for_two_books_two_specialists(): void
    {
        $this->specialistOn($this->business, 'Akinyi Wambui');
        $fourHands = $this->treatmentFor($this->business, ['name' => 'Four-hand massage', 'duration_minutes' => 60, 'specialists_required' => 2]);

        $id = $this->book(['treatmentIds' => [$fourHands->id]])
            ->assertCreated()
            ->assertJsonCount(2, 'data.specialists')
            ->json('data.id');

        $this->assertDatabaseCount('booking_specialists', 2);
        $this->assertSame(2, Booking::find($id)->specialists()->count());

        // Nobody's left for anything else then.
        $this->book(['treatmentIds' => [$this->facial->id]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['startsAt']);
    }

    public function test_a_treatment_for_two_needs_two_free_specialists(): void
    {
        $fourHands = $this->treatmentFor($this->business, ['name' => 'Four-hand massage', 'specialists_required' => 2]);

        $this->getJson('/api/public/businesses/serenity-spa/availability?' . http_build_query([
            'date' => '2027-01-05',
            'treatmentIds' => [$fourHands->id],
        ]))
            ->assertOk()
            ->assertJsonPath('data.specialistsRequired', 2)
            ->assertJsonCount(0, 'data.slots');
    }

    public function test_specialists_only_get_the_treatments_they_do(): void
    {
        $akinyi = $this->specialistOn($this->business, 'Akinyi Wambui');
        $this->wanjiru
            ->treatments()
            ->attach($this->facial);

        // Only Akinyi (who lists nothing, so does everything) does massages.
        $this->book(['treatmentIds' => [$this->massage->id]])
            ->assertCreated()
            ->assertJsonPath('data.specialists.0.name', 'Akinyi');

        $this->book(['treatmentIds' => [$this->massage->id]])
            ->assertUnprocessable();

        $this->assertDatabaseMissing('booking_specialists', ['user_id' => $this->wanjiru->user_id]);
        $this->assertDatabaseHas('booking_specialists', ['user_id' => $akinyi->user_id]);
    }

    public function test_bookings_fit_in_the_specialists_hours_and_skip_time_off(): void
    {
        $this->wanjiru
            ->forceFill(['working_hours' => ['mon' => null, 'tue' => ['open' => '12:00', 'close' => '16:00'], 'wed' => null, 'thu' => null, 'fri' => null, 'sat' => null, 'sun' => null]])
            ->save();

        $this->book()
            ->assertUnprocessable();

        $this->book(['startsAt' => $this->tomorrowAtTen->setTime(12, 0)->toIso8601String()])
            ->assertCreated();

        $this->wanjiru
            ->timeOffs()
            ->create(['starts_at' => $this->tomorrowAtTen->setTime(14, 0), 'ends_at' => $this->tomorrowAtTen->setTime(15, 0)]);

        $this->book(['startsAt' => $this->tomorrowAtTen->setTime(13, 45)->toIso8601String(), 'treatmentIds' => [$this->facial->id]])
            ->assertUnprocessable();

        $this->book(['startsAt' => $this->tomorrowAtTen->setTime(15, 0)->toIso8601String(), 'treatmentIds' => [$this->facial->id]])
            ->assertCreated();
    }

    public function test_in_business_bookings_fit_in_the_businesses_opening_hours(): void
    {
        $this->business
            ->forceFill(['opening_hours' => collect(Business::DAYS)->mapWithKeys(fn ($day) => [$day => ['open' => '09:00', 'close' => '17:00']])->all()])
            ->save();

        // 90 minutes from 16:00 runs past closing.
        $this->book(['startsAt' => $this->tomorrowAtTen->setTime(16, 0)->toIso8601String()])
            ->assertUnprocessable();

        $this->book(['startsAt' => $this->tomorrowAtTen->setTime(15, 30)->toIso8601String()])
            ->assertCreated();
    }

    public function test_a_home_visit_adds_the_fee_and_keeps_travel_time_free(): void
    {
        $this->business
            ->forceFill(['offers_home_visits' => true, 'home_visit_travel_minutes' => 30])
            ->save();

        $id = $this->book([
            'visitType' => 'home_visit',
            'address' => 'Kileleshwa, Othaya Rd, Hse 4',
            'treatmentIds' => [$this->massage->id],
        ])
            ->assertCreated()
            ->assertJsonPath('data.visitType', 'home_visit')
            ->assertJsonPath('data.address', 'Kileleshwa, Othaya Rd, Hse 4')
            ->assertJsonPath('data.homeVisitFee', 1000)
            ->assertJsonPath('data.total', 4500)
            ->json('data.id');

        $this->assertDatabaseHas('bookings', ['id' => $id, 'visit_type' => 'home_visit']);
        $this->assertSame('Kileleshwa, Othaya Rd, Hse 4', $this->customer->refresh()->address);

        // The visit runs 10:00 to 11:00, with 30 minutes to get there and
        // back, so Wanjiru is held 09:30 to 11:30.
        $slots = $this
            ->getJson('/api/public/businesses/serenity-spa/availability?' . http_build_query([
                'date' => '2027-01-05',
                'treatmentIds' => [$this->facial->id],
            ]))
            ->json('data.slots.*.time');

        $this->assertContains('09:00', $slots);
        $this->assertNotContains('09:15', $slots);
        $this->assertContains('11:30', $slots);
    }

    public function test_a_home_visit_needs_an_address_and_a_business_that_does_them(): void
    {
        $this->book(['visitType' => 'home_visit', 'address' => 'Kileleshwa'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['visitType' => "Serenity Spa doesn't do home visits."]);

        $this->business
            ->forceFill(['offers_home_visits' => true])
            ->save();

        $this->book(['visitType' => 'home_visit', 'address' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['address']);

        $this->business
            ->forceFill(['offers_on_site' => false])
            ->save();

        $this->book(['visitType' => 'on_site'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['visitType' => 'Serenity Spa only does home visits.']);
    }

    public function test_bookings_need_notice_and_cannot_be_too_far_ahead(): void
    {
        $this->book(['startsAt' => now()->addMinutes(30)->toIso8601String()])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['startsAt' => 'That time has passed. Pick a later one.']);

        $this->book(['startsAt' => now()->addDays(Booking::BOOKABLE_DAYS + 1)->toIso8601String()])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['startsAt']);
    }

    public function test_bookings_are_numbered_per_business(): void
    {
        $this->specialistOn($this->business, 'Akinyi Wambui');

        $this->book()
            ->assertJsonPath('data.reference', '#0001');

        $this->book()
            ->assertJsonPath('data.reference', '#0002');

        $other = $this->businessFor($this->owner(), ['name' => 'Other']);
        $this->specialistOn($other);

        $this->postJson('/api/public/businesses/other/bookings', $this->booking([
            'treatmentIds' => [$this->treatmentFor($other)->id],
        ]))
            ->assertJsonPath('data.reference', '#0001');
    }

    public function test_the_price_comes_from_the_treatment_not_the_customer(): void
    {
        $this->book([
            'treatmentIds' => [$this->massage->id],
            'price' => 1,
            'total' => 1,
        ])
            ->assertCreated()
            ->assertJsonPath('data.total', 3500);
    }

    public function test_the_business_and_customer_are_told_about_the_booking(): void
    {
        Notification::fake();

        $staff = $this->staffOn($this->business);

        $this->book()
            ->assertCreated();

        Notification::assertSentTo([$this->business->user, $staff], NewBookingNotification::class);
        Notification::assertSentTo(
            new AnonymousNotifiable,
            BookingPlacedNotification::class,
            fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'akinyi@example.com'
        );
    }

    public function test_the_name_and_email_come_from_the_customers_account(): void
    {
        $id = $this->book([
            'customerName' => 'Someone Else',
            'customerEmail' => 'someone@example.com',
        ])
            ->assertCreated()
            ->assertJsonPath('data.customerName', 'Akinyi Otieno')
            ->json('data.id');

        $this->assertDatabaseHas('bookings', [
            'id' => $id,
            'customer_name' => 'Akinyi Otieno',
            'customer_email' => 'akinyi@example.com',
        ]);
    }

    public function test_a_phone_given_when_booking_is_saved_to_an_empty_profile(): void
    {
        $this->specialistOn($this->business, 'Akinyi Wambui');

        $this->book(['customerPhone' => '0712 345 678'])
            ->assertCreated();

        $this->assertSame('0712 345 678', $this->customer->refresh()->phone);

        // From then on the profile's phone is used, and none is asked for.
        $id = $this->book(['customerPhone' => null])
            ->assertCreated()
            ->json('data.id');

        $this->assertDatabaseHas('bookings', ['id' => $id, 'customer_phone' => '0712 345 678']);
    }

    public function test_a_phone_given_when_booking_does_not_replace_the_profiles(): void
    {
        $this->customer
            ->forceFill(['phone' => '0722 000 111'])
            ->save();

        $id = $this->book(['customerPhone' => '0712 345 678'])
            ->assertCreated()
            ->json('data.id');

        $this->assertDatabaseHas('bookings', ['id' => $id, 'customer_phone' => '0712 345 678']);
        $this->assertSame('0722 000 111', $this->customer->refresh()->phone);
    }

    public function test_a_new_booking_is_broadcast_to_the_business(): void
    {
        Event::fake([BookingCreatedEvent::class]);

        $this->book()
            ->assertCreated();

        Event::assertDispatched(
            BookingCreatedEvent::class,
            fn (BookingCreatedEvent $event) => $event->broadcastOn()[0]->name === "private-business.{$this->business->id}"
        );
    }

    public function test_a_booking_needs_a_phone_a_time_and_treatments(): void
    {
        $this->postJson('/api/public/businesses/serenity-spa/bookings', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['customerPhone', 'startsAt', 'paymentMethod', 'treatmentIds'])
            ->assertJsonMissingValidationErrors(['customerName', 'customerEmail', 'address']);

        $this->book([
            'customerPhone' => 'call me',
            'paymentMethod' => 'card',
            'treatmentIds' => [$this->massage->id, $this->massage->id],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['customerPhone', 'paymentMethod', 'treatmentIds.0']);
    }

    public function test_an_account_that_never_agreed_to_the_terms_must_accept_them_to_book(): void
    {
        $this->book(['terms' => null])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['terms' => 'Please accept the Terms of Service and Privacy Policy to book.']);

        $this->book(['terms' => false])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['terms']);

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_accepting_the_terms_on_a_booking_records_them_on_the_account(): void
    {
        $this->book()
            ->assertCreated();

        $this->assertNotNull($this->customer->fresh()->terms_accepted_at);
    }

    public function test_a_customer_who_agreed_on_sign_up_is_not_asked_again(): void
    {
        $this->customer
            ->forceFill(['terms_accepted_at' => now()->subMonth()])
            ->save();

        $this->book(['terms' => null])
            ->assertCreated();

        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_switched_off_treatments_cannot_be_booked(): void
    {
        $this->massage
            ->forceFill(['is_available' => false])
            ->save();

        $this->book()
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['treatmentIds.0']);

        $this->assertDatabaseCount('bookings', 0);
    }

    public function test_another_businesses_treatments_cannot_be_booked(): void
    {
        $foreign = $this->treatmentFor($this->businessFor($this->owner()));

        $this->book(['treatmentIds' => [$foreign->id]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['treatmentIds.0']);
    }

    public function test_a_business_not_taking_bookings_takes_none(): void
    {
        $this->business
            ->forceFill(['is_open' => false])
            ->save();

        $this->book()
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['startsAt' => "Serenity Spa isn't taking bookings right now."]);
    }

    public function test_a_customer_follows_their_booking_by_its_id(): void
    {
        $id = $this->book()
            ->json('data.id');

        Booking::query()
            ->whereKey($id)
            ->update(['status' => Booking::CONFIRMED]);

        $this->getJson("/api/public/bookings/{$id}")
            ->assertOk()
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.business.name', 'Serenity Spa')
            ->assertJsonPath('data.business.cancellationPolicy', 'Late cancellations pay half.')
            ->assertJsonMissingPath('data.customerPhone')
            ->assertJsonMissingPath('data.customerEmail');

        $this->getJson('/api/public/bookings/' . fake()->uuid())
            ->assertNotFound();
    }

    public function test_tracking_shows_who_moved_the_booking_by_first_name(): void
    {
        $receptionist = User::factory()
            ->create(['name' => 'Otieno Ochieng']);
        $id = $this->book()
            ->json('data.id');

        Booking::query()
            ->whereKey($id)
            ->update([
                'status' => Booking::CONFIRMED,
                'confirmed_at' => now(),
                'confirmed_by' => $receptionist->id,
            ]);

        $this->getJson("/api/public/bookings/{$id}")
            ->assertOk()
            ->assertJsonPath('data.steps.pending.by', 'Akinyi Otieno')
            ->assertJsonPath('data.steps.confirmed.by', 'Otieno')
            ->assertJsonMissingPath('data.steps.completed');
    }

    public function test_a_customer_cancels_up_to_the_notice_period_and_the_business_is_told(): void
    {
        Notification::fake();

        $id = $this->book()
            ->assertJsonPath('data.canCancel', true)
            ->assertJsonPath('data.cancellableUntil', '2027-01-04T10:00:00+03:00')
            ->json('data.id');

        $this->postJson("/api/public/bookings/{$id}/cancel")
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.canCancel', false);

        $this->assertDatabaseHas('bookings', ['id' => $id, 'cancelled_by' => $this->customer->id]);

        Notification::assertSentTo($this->business->user, BookingCancelledByCustomerNotification::class);

        // The time is free again.
        $this->book()
            ->assertCreated();
    }

    public function test_it_is_too_late_to_cancel_inside_the_notice_period(): void
    {
        $id = $this->book()
            ->json('data.id');

        $this->travelTo(CarbonImmutable::parse('2027-01-04 10:01', 'Africa/Nairobi'));

        $this->getJson("/api/public/bookings/{$id}")
            ->assertJsonPath('data.canCancel', false);

        $this->postJson("/api/public/bookings/{$id}/cancel")
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        $this->assertDatabaseHas('bookings', ['id' => $id, 'status' => 'pending']);
    }

    public function test_only_the_customer_who_booked_cancels(): void
    {
        $id = $this->book()
            ->json('data.id');

        $this->actingAs(User::factory()->create(), 'sanctum')
            ->postJson("/api/public/bookings/{$id}/cancel")
            ->assertNotFound();
    }

    public function test_every_booking_pays_the_platform_service_fee(): void
    {
        Setting::query()->create(['key' => Booking::SERVICE_FEE_SETTING, 'value' => '150']);

        $this->getJson('/api/public/businesses/serenity-spa')
            ->assertOk()
            ->assertJsonPath('data.serviceFee', ['type' => 'flat', 'value' => 150]);

        $id = $this->book()
            ->assertCreated()
            ->assertJsonPath('data.subtotal', 6000)
            ->assertJsonPath('data.serviceFee', 150)
            ->assertJsonPath('data.total', 6150)
            ->json('data.id');

        // A later change doesn't touch bookings already made.
        Setting::query()
            ->where('key', Booking::SERVICE_FEE_SETTING)
            ->update(['value' => '200']);

        $this->getJson("/api/public/bookings/{$id}")
            ->assertJsonPath('data.serviceFee', 150)
            ->assertJsonPath('data.total', 6150);
    }

    public function test_the_service_fee_can_be_a_percentage_of_the_treatments(): void
    {
        Setting::query()->create(['key' => Booking::SERVICE_FEE_SETTING, 'value' => '5']);
        Setting::query()->create(['key' => Booking::SERVICE_FEE_TYPE_SETTING, 'value' => 'percentage']);

        $this->getJson('/api/public/businesses/serenity-spa')
            ->assertJsonPath('data.serviceFee', ['type' => 'percentage', 'value' => 5]);

        $this->book()
            ->assertCreated()
            ->assertJsonPath('data.subtotal', 6000)
            ->assertJsonPath('data.serviceFee', 300)
            ->assertJsonPath('data.total', 6300);
    }

    public function test_short_links_redirect_under_customer(): void
    {
        $this->get('/businesses')
            ->assertRedirect('/customer/dashboard');

        $this->get('/businesses/serenity-spa')
            ->assertRedirect('/customer/businesses/serenity-spa');

        $this->get("/bookings/{$this->business->id}")
            ->assertRedirect("/customer/bookings/{$this->business->id}");
    }
}
