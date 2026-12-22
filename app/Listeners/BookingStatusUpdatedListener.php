<?php

namespace App\Listeners;

use App\Events\BookingStatusUpdatedEvent;
use App\Models\Booking;
use App\Models\User;
use App\Notifications\BookingCancelledByCustomerNotification;
use App\Notifications\BookingStatusNotification;
use Illuminate\Support\Facades\Notification;

class BookingStatusUpdatedListener
{
    /**
     * Tell the customer about each step the business takes: a signed-in customer
     * on the channels they chose, anyone else by email when they left one.
     * When the customer cancelled it themselves, tell the business instead.
     */
    public function handle(BookingStatusUpdatedEvent $event): void
    {
        $booking = $event->booking;

        if ($booking->status === Booking::CANCELLED && $booking->user_id && $booking->cancelled_by === $booking->user_id) {
            $business = $booking->business;

            Notification::send(
                User::query()
                    ->whereKey($business->user_id)
                    ->orWhereIn("id", $business
                        ->userBusinesses()
                        ->select("user_id"))
                    ->get(),
                new BookingCancelledByCustomerNotification($booking)
            );

            return;
        }

        $notification = new BookingStatusNotification($booking);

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
