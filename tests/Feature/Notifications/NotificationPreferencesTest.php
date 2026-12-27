<?php

namespace Tests\Feature\Notifications;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Businesses\CreatesBusinesses;
use Tests\TestCase;

/**
 * Settings > Notifications: in app, push and email for each category on the
 * user's portal, saved one checkbox at a time.
 */
class NotificationPreferencesTest extends TestCase
{
    use CreatesBusinesses, RefreshDatabase;

    public function test_guests_cannot_see_or_change_preferences(): void
    {
        $this->getJson('/settings/notifications/preferences')->assertUnauthorized();
        $this->putJson('/settings/notifications', ['preferences' => []])->assertUnauthorized();
    }

    public function test_customers_see_the_customer_categories_with_email_on_only_for_reminders(): void
    {
        Sanctum::actingAs(User::factory()->create(['email' => 'wanjiru@example.com']));

        $this->getJson('/settings/notifications/preferences')
            ->assertOk()
            ->assertJsonCount(2, 'categories')
            ->assertJsonPath('categories.0.key', 'booking-updates')
            ->assertJsonPath('categories.0.group', 'Your bookings')
            ->assertJsonPath('categories.0.channels', ['inApp' => true, 'push' => true, 'email' => false])
            ->assertJsonPath('categories.1.key', 'booking-reminders')
            ->assertJsonPath('categories.1.channels', ['inApp' => true, 'push' => true, 'email' => true])
            ->assertJsonPath('email', 'wanjiru@example.com');
    }

    public function test_business_staff_see_the_business_categories(): void
    {
        $owner = $this->owner();
        $this->businessFor($owner);

        Sanctum::actingAs($owner);

        $this->getJson('/settings/notifications/preferences')
            ->assertOk()
            ->assertJsonPath('categories.*.key', ['new-booking', 'referral-signup']);
    }

    public function test_one_checkbox_saves_without_touching_the_others_or_other_settings(): void
    {
        $user = User::factory()
            ->create(['settings' => ['onboardingStep' => 4]]);

        Sanctum::actingAs($user);

        $this->putJson('/settings/notifications', ['preferences' => ['booking-updates' => ['email' => true]]])
            ->assertOk()
            ->assertJsonPath('categories.0.channels', ['inApp' => true, 'push' => true, 'email' => true]);

        $this->putJson('/settings/notifications', ['preferences' => ['booking-updates' => ['push' => '0']]])
            ->assertOk()
            ->assertJsonPath('categories.0.channels', ['inApp' => true, 'push' => false, 'email' => true]);

        $this->assertSame(4, $user->fresh()->settings->onboardingStep);
    }

    public function test_only_the_users_own_categories_and_known_channels_are_accepted(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/settings/notifications', ['preferences' => ['new-booking' => ['email' => true]]])
            ->assertUnprocessable();

        $this->putJson('/settings/notifications', ['preferences' => ['booking-updates' => ['sms' => true]]])
            ->assertUnprocessable();

        $this->putJson('/settings/notifications', ['preferences' => ['booking-updates' => ['email' => 'nope']]])
            ->assertUnprocessable();
    }

    public function test_push_for_new_ones_stays_on(): void
    {
        $owner = $this->owner();
        $this->businessFor($owner);

        Sanctum::actingAs($owner);

        $this->putJson('/settings/notifications', ['preferences' => ['new-booking' => ['push' => false]]])
            ->assertOk()
            ->assertJsonPath('categories.0.channels.push', true)
            ->assertJsonPath('categories.0.locked', ['push']);
    }
}
