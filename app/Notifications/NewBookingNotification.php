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
 * Tells a business's owner and staff a customer booked. The email is optional
 * (the "new booking" category); in-app and push always go out.
 */
class NewBookingNotification extends Notification implements ShouldQueue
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
        return "New booking " . $this->booking->reference();
    }

    /**
     * "Wanjiru booked Deep tissue massage for Sat 21 Dec, 14:00 (home visit,
     * Kileleshwa). KES 4,500 at Serenity Spa."
     */
    protected function bodyLine(): string
    {
        return str($this->booking->customer_name)
            ->append(" booked ", $this->booking
                ->bookingTreatments
                ->pluck("name")
                ->join(", ", " and "))
            ->append(" for ", $this->booking->startsAtLabel())
            ->append($this->booking->isHomeVisit() ? " (home visit, " . $this->booking->address . ")" : "")
            ->append(". KES ", number_format($this->booking->total))
            ->append(" at ", $this->booking->business->name, ".")
            ->toString();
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
