<?php

namespace App\Notifications;

use App\Models\Booking;
use App\Models\BookingTreatment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * The customer's receipt for a new booking: what, when, where and with
 * whom, the business's cancellation policy, and the link to follow it. Goes to
 * the email on the booking.
 */
class BookingPlacedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Booking $booking) {}

    /**
     * @return array<int, string>
     */
    public function via($notifiable): array
    {
        return ["mail"];
    }

    public function toMail($notifiable): MailMessage
    {
        $business = $this->booking->business;

        return $this
            ->booking
            ->bookingTreatments
            ->reduce(
                fn (MailMessage $message, BookingTreatment $treatment) => $message
                    ->line("{$treatment->name} ({$treatment->duration_minutes} min): KES " . number_format($treatment->price)),
                (new MailMessage)
                    ->subject("Your booking " . $this->booking->reference() . " at " . $business->name)
                    ->greeting("Thanks " . $this->booking->customer_name . ",")
                    ->line($business->name . " has your booking for " . $this->booking->startsAtLabel() . ($this->booking->isHomeVisit()
                        ? ", at " . $this->booking->address . "."
                        : ", at " . $business->location . "."))
                    ->when(
                        $this->booking->specialists->isNotEmpty(),
                        fn (MailMessage $message) => $message
                            ->line("With " . $this->booking
                                ->specialists
                                ->map(fn ($specialist) => str($specialist->name)
                                    ->before(" "))
                                ->join(" and ") . ".")
                    )
                    ->line("They'll confirm it shortly.")
            )
            ->when(
                $this->booking->home_visit_fee > 0,
                fn (MailMessage $message) => $message
                    ->line("Home visit: KES " . number_format($this->booking->home_visit_fee))
            )
            ->when(
                $this->booking->service_fee > 0,
                fn (MailMessage $message) => $message
                    ->line("Service fee: KES " . number_format($this->booking->service_fee))
            )
            ->line("Total: KES " . number_format($this->booking->total) . ", paid after your treatment.")
            ->line("You can cancel until " . $this->booking->cancellableUntil()->format("D j M, H:i") . ".")
            ->when(
                $business->cancellation_policy,
                fn (MailMessage $message) => $message
                    ->line("Cancellation policy: " . $business->cancellation_policy)
            )
            ->action("View your booking", $this->booking->trackingUrl());
    }
}
