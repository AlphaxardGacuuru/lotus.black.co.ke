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
 * Tells the customer their booking moved along: confirmed, completed,
 * cancelled by the business or marked a no-show. A signed-in customer gets it on
 * the channels they chose (in the app and by push to start with); anyone
 * else by email.
 */
class BookingStatusNotification extends Notification implements ShouldQueue
{
    use Queueable, RespectsNotificationPreferences;

    public function __construct(public Booking $booking) {}

    /**
     * @return array<int, string>
     */
    public function via($notifiable): array
    {
        return $this->channelsFor($notifiable, NotificationCategory::BOOKING_UPDATES);
    }

    protected function statusName(): string
    {
        return match ($this->booking->status) {
            Booking::NO_SHOW => "Missed",
            default => str($this->booking->status)
                ->replace("_", " ")
                ->ucfirst()
                ->toString(),
        };
    }

    protected function title(): string
    {
        return "Booking " . $this->booking->reference() . ": " . $this->statusName();
    }

    protected function trackingPath(): string
    {
        return "/customer/bookings/" . $this->booking->id;
    }

    protected function statusLine(): string
    {
        $business = $this->booking->business;
        $when = $this->booking->startsAtLabel();

        return match ($this->booking->status) {
            Booking::CONFIRMED => $this->booking->isHomeVisit()
                ? "{$business->name} confirmed your home visit for {$when}, at {$this->booking->address}."
                : "{$business->name} confirmed your booking for {$when}, at {$business->location}.",
            Booking::IN_PROGRESS => "Your treatment at {$business->name} has started. Enjoy!",
            Booking::COMPLETED => "Thanks for visiting {$business->name}. We hope you feel wonderful.",
            Booking::CANCELLED => "{$business->name} cancelled your booking for {$when}. Call them on {$business->phone} if you have any questions.",
            Booking::NO_SHOW => "{$business->name} marked you as not coming to your booking for {$when}. Call them on {$business->phone} to book again.",
            default => "Your booking for {$when} is waiting for {$business->name} to confirm it.",
        };
    }

    public function toMail($notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject($this->title())
            ->greeting("Hi " . $this->booking->customer_name . ",")
            ->line($this->statusLine())
            ->action("View your booking", $this->booking->trackingUrl());

        // Guests have no settings to turn these off in, so no unsubscribe link.
        return $this->withUnsubscribe($message, $notifiable, NotificationCategory::BOOKING_UPDATES);
    }

    /**
     * @return array<string, string>
     */
    public function toArray($notifiable): array
    {
        return [
            "url" => $this->trackingPath(),
            "from" => $this->booking->business->name,
            "message" => $this->statusLine(),
        ];
    }

    public function toWebPush($notifiable, $notification): WebPushMessage
    {
        return $this->pushMessage($this->title(), $this->statusLine(), $this->trackingPath())
            ->turnOffAction($notifiable, NotificationCategory::BOOKING_UPDATES);
    }
}
