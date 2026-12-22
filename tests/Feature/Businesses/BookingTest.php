<?php

namespace Tests\Feature\Businesses;

use App\Events\BookingStatusUpdatedEvent;
use App\Models\Booking;
use App\Models\Business;
use App\Models\User;
use App\Notifications\BookingStatusNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use NotificationChannels\WebPush\WebPushChannel;
use Tests\TestCase;

/**
 * The business's side: the day's bookings, moving bookings along and recording
 * payment.
 */
class BookingTest extends TestCase
{
    use CreatesBusinesses, RefreshDatabase;

    private User $owner;

    private Business $business;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = $this->owner();
        $this->business = $this->businessFor($this->owner);
    }

    private function bookingFor(Business $business, array $attributes = []): Booking
    {
        return Booking::factory()
            ->forBusiness($business)
            ->create($attributes);
    }

    public function test_the_list_shows_only_the_users_businesses_bookings(): void
    {
        $this->bookingFor($this->business, ['customer_name' => 'Mine']);
        $this->bookingFor($this->businessFor($this->owner()), ['customer_name' => 'Theirs']);

        $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/bookings')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.customerName', 'Mine');
    }

    public function test_open_lists_only_bookings_still_to_do(): void
    {
        $this->bookingFor($this->business, ['status' => Booking::PENDING]);
        $this->bookingFor($this->business, ['status' => Booking::CONFIRMED]);
        $this->bookingFor($this->business, ['status' => Booking::COMPLETED]);
        $this->bookingFor($this->business, ['status' => Booking::CANCELLED]);
        $this->bookingFor($this->business, ['status' => Booking::NO_SHOW]);

        $statuses = $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/bookings?status=open')
            ->assertOk()
            ->json('data.*.status');

        $this->assertEqualsCanonicalizing(['pending', 'confirmed'], $statuses);
    }

    public function test_a_day_lists_that_days_bookings_soonest_first(): void
    {
        $tomorrow = now()
            ->addDay()
            ->startOfDay();

        collect([
            'Afternoon' => $tomorrow->copy()->setTime(15, 0),
            'Morning' => $tomorrow->copy()->setTime(9, 0),
            'Next day' => $tomorrow->copy()->addDay()->setTime(9, 0),
        ])
            ->each(fn ($startsAt, string $name) => Booking::factory()
                ->forBusiness($this->business)
                ->at($startsAt)
                ->create(['customer_name' => $name]));

        $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/bookings?date=' . $tomorrow->toDateString())
            ->assertOk()
            ->assertJsonPath('data.*.customerName', ['Morning', 'Afternoon']);
    }

    public function test_bookings_filter_by_specialist(): void
    {
        $wanjiru = $this->specialistOn($this->business, 'Wanjiru');
        $akinyi = $this->specialistOn($this->business, 'Akinyi');

        $this->bookingFor($this->business, ['customer_name' => 'With Wanjiru'])
            ->specialists()
            ->attach($wanjiru->user_id);
        $this->bookingFor($this->business, ['customer_name' => 'With Akinyi'])
            ->specialists()
            ->attach($akinyi->user_id);

        $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/bookings?specialistId=' . $wanjiru->user_id)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.customerName', 'With Wanjiru')
            ->assertJsonPath('data.0.specialists.0.name', 'Wanjiru');
    }

    public function test_the_list_searches_by_customer_address_or_number(): void
    {
        $this->bookingFor($this->business, ['customer_name' => 'Achieng']);
        Booking::factory()
            ->forBusiness($this->business)
            ->homeVisit('Kilimani, Argwings Kodhek Rd')
            ->create(['customer_name' => 'Kamau']);

        $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/bookings?search=Kilimani')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.customerName', 'Kamau');
    }

    public function test_staff_confirm_a_booking_and_the_customer_is_emailed(): void
    {
        Notification::fake();

        $booking = $this->bookingFor($this->business, ['customer_email' => 'kamau@example.com']);

        $this->actingAs($this->staffOn($this->business), 'sanctum')
            ->putJson("/api/bookings/{$booking->id}", ['status' => 'confirmed'])
            ->assertOk()
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.nextStatuses', ['in_progress', 'cancelled', 'no_show']);

        Notification::assertSentTo(
            new AnonymousNotifiable,
            BookingStatusNotification::class,
            fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'kamau@example.com'
        );
    }

    public function test_a_signed_in_customer_gets_booking_updates_in_the_app_and_by_push(): void
    {
        Notification::fake();

        $customer = User::factory()
            ->create();
        $booking = $this->bookingFor($this->business, [
            'user_id' => $customer->id,
            'customer_email' => $customer->email,
        ]);

        $this->actingAs($this->owner, 'sanctum')
            ->putJson("/api/bookings/{$booking->id}", ['status' => 'confirmed'])
            ->assertOk();

        Notification::assertSentTo(
            $customer,
            BookingStatusNotification::class,
            fn ($notification, array $channels) => $channels === ['database', WebPushChannel::class]
        );
    }

    public function test_status_changes_are_broadcast_to_the_business(): void
    {
        Event::fake([BookingStatusUpdatedEvent::class]);

        $booking = $this->bookingFor($this->business);

        $this->actingAs($this->owner, 'sanctum')
            ->putJson("/api/bookings/{$booking->id}", ['status' => 'confirmed'])
            ->assertOk();

        Event::assertDispatched(BookingStatusUpdatedEvent::class);
    }

    public function test_bookings_only_move_forward(): void
    {
        $booking = $this->bookingFor($this->business, ['status' => Booking::PENDING]);

        $this->actingAs($this->owner, 'sanctum')
            ->putJson("/api/bookings/{$booking->id}", ['status' => 'completed'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        $completed = $this->bookingFor($this->business, ['status' => Booking::COMPLETED]);

        $this->actingAs($this->owner, 'sanctum')
            ->putJson("/api/bookings/{$completed->id}", ['status' => 'cancelled'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    public function test_a_treatment_under_way_cannot_be_cancelled(): void
    {
        $booking = $this->bookingFor($this->business, ['status' => Booking::IN_PROGRESS]);

        $this->actingAs($this->owner, 'sanctum')
            ->putJson("/api/bookings/{$booking->id}", ['status' => 'cancelled'])
            ->assertUnprocessable();
    }

    public function test_only_a_confirmed_booking_can_be_a_no_show(): void
    {
        $pending = $this->bookingFor($this->business, ['status' => Booking::PENDING]);

        $this->actingAs($this->owner, 'sanctum')
            ->putJson("/api/bookings/{$pending->id}", ['status' => 'no_show'])
            ->assertUnprocessable();

        $confirmed = $this->bookingFor($this->business, ['status' => Booking::CONFIRMED]);

        $this->actingAs($this->owner, 'sanctum')
            ->putJson("/api/bookings/{$confirmed->id}", ['status' => 'no_show'])
            ->assertOk()
            ->assertJsonPath('data.status', 'no_show')
            ->assertJsonPath('data.nextStatuses', []);
    }

    public function test_completing_a_booking_marks_it_paid(): void
    {
        $booking = $this->bookingFor($this->business, ['status' => Booking::IN_PROGRESS]);

        $this->actingAs($this->owner, 'sanctum')
            ->putJson("/api/bookings/{$booking->id}", ['status' => 'completed'])
            ->assertOk()
            ->assertJsonPath('data.isPaid', true);
    }

    public function test_the_business_records_and_undoes_payment(): void
    {
        $booking = $this->bookingFor($this->business, ['payment_method' => 'cash']);

        $this->actingAs($this->owner, 'sanctum')
            ->putJson("/api/bookings/{$booking->id}", ['paid' => true, 'paymentMethod' => 'mpesa'])
            ->assertOk()
            ->assertJsonPath('data.isPaid', true)
            ->assertJsonPath('data.paymentMethod', 'mpesa');

        $this->actingAs($this->owner, 'sanctum')
            ->putJson("/api/bookings/{$booking->id}", ['paid' => false])
            ->assertOk()
            ->assertJsonPath('data.isPaid', false);
    }

    public function test_each_step_records_who_handled_it_and_when(): void
    {
        $booking = $this->bookingFor($this->business);
        $receptionist = $this->staffOn($this->business);
        $specialist = $this->staffOn($this->business);

        $this->actingAs($receptionist, 'sanctum')
            ->putJson("/api/bookings/{$booking->id}", ['status' => 'confirmed'])
            ->assertOk()
            ->assertJsonPath('data.handledBy', $receptionist->name);

        $this->travel(1)->days();

        $this->actingAs($specialist, 'sanctum')
            ->putJson("/api/bookings/{$booking->id}", ['status' => 'in_progress'])
            ->assertOk();

        $this->travel(1)->hours();

        $this->actingAs($specialist, 'sanctum')
            ->putJson("/api/bookings/{$booking->id}", ['status' => 'completed'])
            ->assertOk()
            ->assertJsonPath('data.handledBy', $specialist->name)
            ->assertJsonPath('data.steps.*.step', ['booked', 'confirmed', 'started', 'completed', 'paid'])
            ->assertJsonPath('data.steps.1.by', $receptionist->name)
            ->assertJsonPath('data.steps.3.by', $specialist->name)
            ->assertJsonPath('data.steps.4.by', $specialist->name);

        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'confirmed_by' => $receptionist->id,
            'started_by' => $specialist->id,
            'completed_by' => $specialist->id,
            'paid_by' => $specialist->id,
        ]);
    }

    public function test_the_list_shows_who_is_handling_each_booking(): void
    {
        $booking = $this->bookingFor($this->business);
        $this->bookingFor($this->business);

        $this->actingAs($this->owner, 'sanctum')
            ->putJson("/api/bookings/{$booking->id}", ['status' => 'confirmed'])
            ->assertOk();

        $handlers = $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/bookings?status=open')
            ->assertOk()
            ->json('data.*.handledBy');

        $this->assertEqualsCanonicalizing([$this->owner->name, null], $handlers);
    }

    public function test_marking_paid_records_who_and_undoing_clears_it(): void
    {
        $booking = $this->bookingFor($this->business);

        $this->actingAs($this->owner, 'sanctum')
            ->putJson("/api/bookings/{$booking->id}", ['paid' => true])
            ->assertOk()
            ->assertJsonPath('data.steps.1.step', 'paid')
            ->assertJsonPath('data.steps.1.by', $this->owner->name);

        $this->actingAs($this->owner, 'sanctum')
            ->putJson("/api/bookings/{$booking->id}", ['paid' => false])
            ->assertOk()
            ->assertJsonCount(1, 'data.steps');

        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'paid_by' => null]);
    }

    public function test_deleting_a_staff_account_keeps_the_booking(): void
    {
        $booking = $this->bookingFor($this->business);
        $staff = $this->staffOn($this->business);

        $this->actingAs($staff, 'sanctum')
            ->putJson("/api/bookings/{$booking->id}", ['status' => 'confirmed'])
            ->assertOk();

        $staff->delete();

        $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'confirmed_by' => null]);
        $this->assertNotNull($booking->fresh()->confirmed_at);
    }

    public function test_completed_on_lists_bookings_completed_that_day(): void
    {
        $today = $this->bookingFor($this->business, ['status' => Booking::IN_PROGRESS]);
        $earlier = $this->bookingFor($this->business, ['status' => Booking::IN_PROGRESS]);
        $this->bookingFor($this->business, ['status' => Booking::CONFIRMED]);

        $this->travel(-1)->days();
        $this->actingAs($this->owner, 'sanctum')
            ->putJson("/api/bookings/{$earlier->id}", ['status' => 'completed'])
            ->assertOk();
        $this->travelBack();

        $this->actingAs($this->owner, 'sanctum')
            ->putJson("/api/bookings/{$today->id}", ['status' => 'completed'])
            ->assertOk();

        $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/bookings?completedOn=' . now()->toDateString())
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $today->id);
    }

    public function test_another_owner_cannot_see_or_change_a_booking(): void
    {
        $booking = $this->bookingFor($this->business);
        $stranger = $this->owner();

        $this->actingAs($stranger, 'sanctum')
            ->getJson("/api/bookings/{$booking->id}")
            ->assertForbidden();

        $this->actingAs($stranger, 'sanctum')
            ->putJson("/api/bookings/{$booking->id}", ['status' => 'cancelled'])
            ->assertForbidden();
    }
}
