<?php

namespace App\Notifications;

use App\Enums\NotificationCategory;
use App\Models\Booking;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use App\Notifications\Messages\WebPushMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Reminds the customer of a booking the day before, and shortly before it
 * starts (`$soon`), on the channels they chose for reminders.
 */
class BookingReminderNotification extends Notification implements ShouldQueue
{
    use Queueable, RespectsNotificationPreferences;

    public function __construct(public Booking $booking, public bool $soon = false) {}

    /**
     * @return array<int, string>
     */
    public function via($notifiable): array
    {
        return $this->channelsFor($notifiable, NotificationCategory::BOOKING_REMINDERS);
    }

    protected function title(): string
    {
        return $this->soon
            ? "Your booking at " . $this->booking->business->name . " starts at " . $this->booking->starts_at->format("H:i")
            : "Your booking at " . $this->booking->business->name . " is tomorrow";
    }

    protected function bodyLine(): string
    {
        $treatments = $this->booking
            ->bookingTreatments
            ->pluck("name")
            ->join(", ", " and ");

        return $this->booking->isHomeVisit()
            ? "{$treatments}, {$this->booking->startsAtLabel()}, at {$this->booking->address}."
            : "{$treatments}, {$this->booking->startsAtLabel()}, at {$this->booking->business->location}.";
    }

    protected function trackingPath(): string
    {
        return "/customer/bookings/" . $this->booking->id;
    }

    public function toMail($notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject($this->title())
            ->greeting("Hi " . $this->booking->customer_name . ",")
            ->line($this->bodyLine())
            ->when(
                ! $this->soon && $this->booking->cancellableByCustomer(),
                fn (MailMessage $message) => $message
                    ->line("Can't make it? Cancel by " . $this->booking->cancellableUntil()->format("D j M, H:i") . " so someone else can book the time.")
            )
            ->action("View your booking", $this->booking->trackingUrl());

        return $this->withUnsubscribe($message, $notifiable, NotificationCategory::BOOKING_REMINDERS);
    }

    /**
     * @return array<string, string>
     */
    public function toArray($notifiable): array
    {
        return [
            "url" => $this->trackingPath(),
            "from" => $this->booking->business->name,
            "message" => $this->title() . ". " . $this->bodyLine(),
        ];
    }

    public function toWebPush($notifiable, $notification): WebPushMessage
    {
        return $this->pushMessage($this->title(), $this->bodyLine(), $this->trackingPath())
            ->turnOffAction($notifiable, NotificationCategory::BOOKING_REMINDERS);
    }
}
