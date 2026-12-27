<?php

namespace Tests\Feature\Notifications;

use App\Enums\NotificationCategory;
use App\Models\Booking;
use App\Models\User;
use App\Notifications\JobFailedNotification;
use App\Notifications\NewBookingNotification;
use Exception;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Event;
use NotificationChannels\WebPush\WebPushChannel;
use NotificationChannels\WebPush\WebPushMessage;
use Tests\TestCase;

/**
 * Each category goes out only on the channels its user picked: in the app
 * and by push until they change it, by email only once they turn it on.
 */
class EmailPreferenceChannelsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Every category on every channel.
     */
    private function allOnUser(): User
    {
        return User::factory()
            ->create([
                'notification_preferences' => collect(NotificationCategory::cases())
                    ->mapWithKeys(fn (NotificationCategory $category) => [
                        $category->value => array_fill_keys(NotificationCategory::CHANNELS, true),
                    ])
                    ->all(),
            ]);
    }

    private function newBooking(): NewBookingNotification
    {
        return new NewBookingNotification(Booking::factory()
            ->create());
    }

    public function test_new_users_get_in_app_and_push_and_email_only_for_reminders(): void
    {
        $user = User::factory()
            ->create();

        collect(NotificationCategory::cases())
            ->each(fn (NotificationCategory $category) => $this->assertSame(
                $category === NotificationCategory::BOOKING_REMINDERS,
                $user->wantsNotification($category, 'email'),
                $category->value
            ));

        $this->assertSame(['database', WebPushChannel::class], $this->newBooking()->via($user));
    }

    public function test_turning_email_on_adds_the_mail_channel(): void
    {
        $this->assertSame(['database', WebPushChannel::class, 'mail'], $this->newBooking()->via($this->allOnUser()));
    }

    public function test_each_channel_turns_off_on_its_own(): void
    {
        $user = User::factory()
            ->create(['notification_preferences' => ['new-booking' => ['in_app' => false]]]);

        $this->assertSame([WebPushChannel::class], $this->newBooking()->via($user));
    }

    public function test_real_send_stores_the_in_app_notification_and_emails_only_when_asked(): void
    {
        Event::fake([MessageSent::class]);

        $user = User::factory()
            ->create();
        $user->notify($this->newBooking());

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $user->id,
            'type' => NewBookingNotification::class,
        ]);
        Event::assertNotDispatched(MessageSent::class);

        $this
            ->allOnUser()
            ->notify($this->newBooking());

        Event::assertDispatched(MessageSent::class);
    }

    public function test_transactional_notifications_ignore_preferences(): void
    {
        $channels = (new JobFailedNotification('SomeJob', new Exception('boom')))
            ->via(User::factory()->create());

        $this->assertContains('mail', $channels);
        $this->assertContains(WebPushChannel::class, $channels);
    }

    public function test_optional_email_carries_a_signed_unsubscribe_link(): void
    {
        $user = $this->allOnUser();

        $html = (string) $this
            ->newBooking()
            ->toMail($user)
            ->render();

        $this->assertStringContainsString('/unsubscribe/' . $user->id . '/new-booking', $html);
        $this->assertStringContainsString('signature=', $html);
    }

    public function test_transactional_email_has_no_unsubscribe_link(): void
    {
        $user = User::factory()
            ->create();

        $html = (string) (new JobFailedNotification('SomeJob', new Exception('boom')))
            ->toMail($user)
            ->render();

        $this->assertStringNotContainsString('/unsubscribe/', $html);
    }

    public function test_web_push_payload_opens_the_booking_queue(): void
    {
        $message = $this
            ->newBooking()
            ->toWebPush(User::factory()->create(), null);

        $this->assertInstanceOf(WebPushMessage::class, $message);
        $this->assertSame('/admin/bookings', $message->toArray()['data']['url']);
    }
}
