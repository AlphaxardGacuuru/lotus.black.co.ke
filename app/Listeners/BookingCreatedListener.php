<?php

namespace App\Listeners;

use App\Events\BookingCreatedEvent;
use App\Models\User;
use App\Notifications\BookingPlacedNotification;
use App\Notifications\NewBookingNotification;
use Illuminate\Support\Facades\Notification;

class BookingCreatedListener
{
    /**
     * Tell the business's owner and staff, and send the customer a receipt
     * with the tracking link when they left an email.
     */
    public function handle(BookingCreatedEvent $event): void
    {
        $business = $event
            ->booking
            ->business;

        $managers = User::query()
            ->whereKey($business->user_id)
            ->orWhereIn("id", $business
                ->userBusinesses()
                ->select("user_id"))
            ->get();

        Notification::send($managers, new NewBookingNotification($event->booking));

        if ($event->booking->customer_email) {
            Notification::route("mail", $event->booking->customer_email)
                ->notify(new BookingPlacedNotification($event->booking));
        }
    }
}
