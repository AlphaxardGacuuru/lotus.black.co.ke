<?php

namespace App\Jobs;

use App\Models\Booking;
use App\Notifications\BookingReminderNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

/**
 * Reminds customers of their bookings: the day before (when they booked
 * further ahead than that), and an hour before (when they booked more than
 * two hours ahead). Each reminder goes out once.
 */
class SendBookingRemindersJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function handle(): void
    {
        $this
            ->due("reminded_day_before_at", now()->addDay(), hoursAhead: 24)
            ->each(fn (Booking $booking) => $this->remind($booking, "reminded_day_before_at", soon: false));

        $this
            ->due("reminded_soon_at", now()->addHour(), hoursAhead: 2)
            ->each(fn (Booking $booking) => $this->remind($booking, "reminded_soon_at", soon: true));
    }

    /**
     * Upcoming bookings starting before `$until` that haven't had this
     * reminder, made at least `$hoursAhead` hours before they start.
     *
     * @return Collection<int, Booking>
     */
    protected function due(string $column, \DateTimeInterface $until, int $hoursAhead): Collection
    {
        return Booking::query()
            ->with(["business", "user", "bookingTreatments"])
            ->whereIn("status", [Booking::PENDING, Booking::CONFIRMED])
            ->whereNull($column)
            ->where(fn (Builder $query) => $query
                ->where("starts_at", ">", now())
                ->where("starts_at", "<=", $until))
            ->get()
            ->filter(fn (Booking $booking) => $booking
                ->created_at
                ->lessThanOrEqualTo($booking->starts_at->copy()->subHours($hoursAhead)));
    }

    protected function remind(Booking $booking, string $column, bool $soon): void
    {
        $booking
            ->forceFill([$column => now()])
            ->save();

        $notification = new BookingReminderNotification($booking, $soon);

        if ($booking->user) {
            $booking->user->notify($notification);

            return;
        }

        if ($booking->customer_email) {
            Notification::route("mail", $booking->customer_email)
                ->notify($notification);
        }
    }
}
