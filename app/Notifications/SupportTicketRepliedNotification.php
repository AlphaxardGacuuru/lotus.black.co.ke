<?php

namespace App\Notifications;

use App\Models\SupportTicketMessage;
use App\Notifications\Concerns\RespectsNotificationPreferences;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;

/**
 * Someone on the support team replied to the customer's conversation. It's
 * worded as Black Lotus, like the assistant, so the customer can't tell a
 * person took over.
 */
class SupportTicketRepliedNotification extends Notification implements ShouldQueue
{
    use Queueable, RespectsNotificationPreferences;

    public function __construct(protected SupportTicketMessage $message) {}

    /**
     * @return array<int, string>
     */
    public function via($notifiable): array
    {
        return ['database', WebPushChannel::class];
    }

    protected function url(): string
    {
        return '/admin/support';
    }

    protected function bodyLine(): string
    {
        return 'Black Lotus replied: ' . Str::limit($this->message->body, 120);
    }

    public function toArray($notifiable): array
    {
        return [
            'url' => $this->url(),
            'from' => 'Black Lotus',
            'message' => $this->bodyLine(),
        ];
    }

    public function toWebPush($notifiable, $notification): WebPushMessage
    {
        return $this->pushMessage('New reply from Black Lotus', $this->bodyLine(), $this->url());
    }
}
