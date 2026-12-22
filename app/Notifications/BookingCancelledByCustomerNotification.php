<?php

namespace App\Notifications;

use App\Enums\NotificationCategory;
use App\Models\Booking;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use NotificationChannels\WebPush\WebPushMessage;

/**
 * Tells a business's owner and staff a customer cancelled their booking, so the
 * time is free again. Sent like new bookings (the "new booking" category).
 */
class BookingCancelledByCustomerNotification extends Notification implements ShouldQueue
{
    use Queueable, RespectsNotificationPreferences;

    public function __construct(public Booking $booking) {}

    /**
     * @return array<int, string>
     */
    public function via($notifiable): array
    {
        return $this->channelsFor($notifiable, NotificationCategory::NEW_BOOKING);
    }

    protected function title(): string
    {
        return "Booking " . $this->booking->reference() . " cancelled";
    }

    protected function bodyLine(): string
    {
        return $this->booking->customer_name . " cancelled their booking for " . $this->booking->startsAtLabel() . " at " . $this->booking->business->name . ".";
    }

    public function toMail($notifiable): MailMessage
    {
        $message = (new MailMessage)
            ->subject($this->title())
            ->greeting("Hi " . $notifiable->name . ",")
            ->line($this->bodyLine())
            ->action("Open bookings", url("/admin/bookings"));

        return $this->withUnsubscribe($message, $notifiable, NotificationCategory::NEW_BOOKING);
    }

    /**
     * @return array<string, string>
     */
    public function toArray($notifiable): array
    {
        return [
            "url" => "/admin/bookings",
            "from" => $this->booking->customer_name,
            "message" => $this->bodyLine(),
        ];
    }

    public function toWebPush($notifiable, $notification): WebPushMessage
    {
        return $this->pushMessage($this->title(), $this->bodyLine(), "/admin/bookings");
    }
}
