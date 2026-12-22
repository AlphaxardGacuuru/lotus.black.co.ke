<?php

namespace Tests\Feature;

use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Businesses\CreatesBusinesses;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use CreatesBusinesses, RefreshDatabase;

    public function test_the_dashboard_page_is_served_by_the_business(): void
    {
        $this->get('/admin/dashboard')
            ->assertOk();
    }

    public function test_guests_cannot_read_dashboard_data(): void
    {
        $this->getJson('/api/dashboard')
            ->assertUnauthorized();
    }

    public function test_an_owner_sees_todays_appointments_and_takings_for_their_businesses(): void
    {
        $owner = $this->owner();
        $business = $this->businessFor($owner);
        $today = now()->setTime(11, 0);

        collect([
            [1, 3000, Booking::PENDING],
            [2, 2000, Booking::COMPLETED],
            [3, 9990, Booking::CANCELLED],
            [4, 8000, Booking::NO_SHOW],
        ])
            ->each(fn (array $booking) => Booking::factory()
                ->forBusiness($business)
                ->at($today)
                ->create(['number' => $booking[0], 'total' => $booking[1], 'status' => $booking[2]]));

        // Tomorrow's doesn't count today.
        Booking::factory()
            ->forBusiness($business)
            ->at($today->copy()->addDay())
            ->create(['number' => 5, 'total' => 4000]);

        Booking::factory()
            ->forBusiness($this->businessFor($this->owner()))
            ->at($today)
            ->create(['number' => 1, 'total' => 5000]);

        $this->actingAs($owner, 'sanctum')
            ->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('data.businessesCount', 1)
            ->assertJsonPath('data.bookingsToday', 2)
            ->assertJsonPath('data.salesToday', 5000)
            ->assertJsonPath('data.openBookings.pending', 2)
            ->assertJsonPath('data.openBookings.confirmed', 0)
            ->assertJsonCount(7, 'data.salesByDay')
            ->assertJsonPath('data.salesByDay.6.sales', 5000);
    }

    public function test_one_business_can_be_picked(): void
    {
        $owner = $this->owner();
        $first = $this->businessFor($owner);
        $second = $this->businessFor($owner);

        Booking::factory()
            ->forBusiness($first)
            ->at(now()->setTime(11, 0))
            ->create(['number' => 1]);

        Booking::factory()
            ->forBusiness($second)
            ->at(now()->setTime(11, 0))
            ->create(['number' => 1]);

        $this->actingAs($owner, 'sanctum')
            ->getJson("/api/dashboard?businessId={$first->id}")
            ->assertOk()
            ->assertJsonPath('data.bookingsToday', 1);
    }

    public function test_a_foreign_business_id_shows_nothing(): void
    {
        $foreign = $this->businessFor($this->owner());

        Booking::factory()
            ->forBusiness($foreign)
            ->create(['number' => 1]);

        $this->actingAs($this->owner(), 'sanctum')
            ->getJson("/api/dashboard?businessId={$foreign->id}")
            ->assertOk()
            ->assertJsonPath('data.bookingsToday', 0);
    }

    public function test_the_platform_dashboard_is_for_super_admins_only(): void
    {
        $this->actingAs($this->owner(), 'sanctum')
            ->getJson('/api/super/dashboard')
            ->assertForbidden();

        $this->businessFor($this->owner());

        $this->actingAs($this->superAdmin(), 'sanctum')
            ->getJson('/api/super/dashboard')
            ->assertOk()
            ->assertJsonPath('data.businessesCount', 1);
    }
}
