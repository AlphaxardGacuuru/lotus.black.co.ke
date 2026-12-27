<?php

namespace App\Enums;

/**
 * The notifications a user chooses channels for in Settings > Notifications:
 * in the app (the bell), as a push notification, or by email. Anything not
 * listed here (booking receipts, account security, support replies, job
 * failure alerts) always goes out the way it's sent.
 *
 * The value is what unsubscribe links carry, so it never changes.
 */
enum NotificationCategory: string
{
    case NEW_BOOKING = 'new-booking';
    case REFERRAL_SIGNUP = 'referral-signup';
    case BOOKING_UPDATES = 'booking-updates';
    case BOOKING_REMINDERS = 'booking-reminders';

    /**
     * The channels a category can arrive on, as stored in
     * users.notification_preferences.
     */
    public const CHANNELS = ['in_app', 'push', 'email'];

    /**
     * The heading it sits under on the settings page.
     */
    public function group(): string
    {
        return match ($this) {
            self::NEW_BOOKING => 'Bookings',
            self::REFERRAL_SIGNUP => 'Referrals',
            self::BOOKING_UPDATES, self::BOOKING_REMINDERS => 'Your bookings',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::NEW_BOOKING => 'New bookings',
            self::REFERRAL_SIGNUP => 'Referral signups',
            self::BOOKING_UPDATES => 'Booking updates',
            self::BOOKING_REMINDERS => 'Reminders',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::NEW_BOOKING => 'Someone books, or cancels a booking, at one of your businesses.',
            self::REFERRAL_SIGNUP => 'Someone joins using your referral link.',
            self::BOOKING_UPDATES => 'Your booking is confirmed, completed or cancelled.',
            self::BOOKING_REMINDERS => 'The day before your booking, and an hour before it starts.',
        };
    }

    /**
     * Whose it is: "admin" for people running a business, "customer" for
     * people booking. Each sees only their own portal's on the settings page.
     */
    public function portal(): string
    {
        return match ($this) {
            self::NEW_BOOKING, self::REFERRAL_SIGNUP => 'admin',
            self::BOOKING_UPDATES, self::BOOKING_REMINDERS => 'customer',
        };
    }

    /**
     * Until the user changes it: in the app and by push, and by email only
     * for reminders, which save a missed appointment.
     *
     * @return array<string, bool>
     */
    public function defaults(): array
    {
        return ['in_app' => true, 'push' => true, 'email' => $this === self::BOOKING_REMINDERS];
    }

    /**
     * Channels that can't be turned off: push for new bookings, so a business
     * never misses one.
     *
     * @return array<int, string>
     */
    public function lockedChannels(): array
    {
        return $this === self::NEW_BOOKING ? ['push'] : [];
    }
}
