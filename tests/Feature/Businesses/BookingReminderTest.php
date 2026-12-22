<?php

namespace Tests\Feature\Businesses;

use App\Jobs\SendBookingRemindersJob;
use App\Models\Booking;
use App\Models\Business;
use App\Models\User;
use App\Notifications\BookingReminderNotification;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Customers are reminded the day before a booking and an hour before it,
 * once each, but not of bookings they've only just made.
 */
class BookingReminderTest extends TestCase
{
    use CreatesBusinesses, RefreshDatabase;

    private Business $business;

    private User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();

        $this->travelTo(CarbonImmutable::parse('2027-01-04 09:00', 'Africa/Nairobi'));

        $this->business = $this->businessFor($this->owner());
        $this->customer = User::factory()->create();
    }

    private function bookingAt(CarbonImmutable $startsAt, array $attributes = []): Booking
    {
        return Booking::factory()
            ->forBusiness($this->business)
            ->at($startsAt)
            ->create([
                'user_id' => $this->customer->id,
                'status' => Booking::CONFIRMED,
                'created_at' => now()->subDays(3),
                ...$attributes,
            ]);
    }

    public function test_customers_are_reminded_the_day_before_once(): void
    {
        $booking = $this->bookingAt(now()->addHours(20));
        $this->bookingAt(now()->addDays(2));

        (new SendBookingRemindersJob)->handle();
        (new SendBookingRemindersJob)->handle();

        Notification::assertSentToTimes($this->customer, BookingReminderNotification::class, 1);
        Notification::assertSentTo(
            $this->customer,
            BookingReminderNotification::class,
            fn (BookingReminderNotification $notification) => $notification->booking->is($booking) && ! $notification->soon
        );
        $this->assertNotNull($booking->fresh()->reminded_day_before_at);
    }

    public function test_customers_are_reminded_an_hour_before(): void
    {
        $booking = $this->bookingAt(now()->addMinutes(50), ['reminded_day_before_at' => now()->subDay()]);

        (new SendBookingRemindersJob)->handle();

        Notification::assertSentTo(
            $this->customer,
            BookingReminderNotification::class,
            fn (BookingReminderNotification $notification) => $notification->booking->is($booking) && $notification->soon
        );
    }

    public function test_bookings_just_made_are_not_reminded_of(): void
    {
        // Made 100 minutes before it starts: too late for either.
        $this->bookingAt(now()->addMinutes(90), ['created_at' => now()->subMinutes(10)]);

        $this->travel(40)->minutes();

        (new SendBookingRemindersJob)->handle();

        Notification::assertNothingSent();
    }

    public function test_cancelled_bookings_are_not_reminded_of(): void
    {
        $this->bookingAt(now()->addHours(20), ['status' => Booking::CANCELLED]);

        (new SendBookingRemindersJob)->handle();

        Notification::assertNothingSent();
    }
}
