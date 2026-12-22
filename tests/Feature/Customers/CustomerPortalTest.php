<?php

namespace Tests\Feature\Customers;

use App\Models\Booking;
use App\Models\Business;
use App\Models\SupportTicket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Businesses\CreatesBusinesses;
use Tests\TestCase;

/**
 * Every signed-in user is a customer too: bookings they make show in their
 * customer portal, with their own support tickets.
 */
class CustomerPortalTest extends TestCase
{
    use CreatesBusinesses, RefreshDatabase;

    private Business $business;

    protected function setUp(): void
    {
        parent::setUp();

        $this->business = $this->businessFor($this->owner(), ['name' => 'Serenity Spa']);
        $this->specialistOn($this->business);
    }

    private function bookingBy(?User $customer, array $attributes = []): Booking
    {
        return Booking::factory()
            ->forBusiness($this->business)
            ->create([
                'user_id' => $customer?->id,
                ...$attributes,
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function booking(): array
    {
        return [
            'customerPhone' => '0712 345 678',
            'paymentMethod' => 'cash',
            'startsAt' => now()->addDay()->setTime(10, 0)->toIso8601String(),
            'treatmentIds' => [$this->treatmentFor($this->business, ['price' => 2500])->id],
            'terms' => true,
        ];
    }

    public function test_a_booking_made_while_signed_in_belongs_to_the_customer(): void
    {
        $customer = $this->owner();

        $this->actingAs($customer, 'sanctum')
            ->postJson('/api/public/businesses/serenity-spa/bookings', $this->booking())
            ->assertCreated();

        $this->assertSame($customer->id, Booking::query()
            ->sole()
            ->user_id);
    }

    public function test_a_guest_cannot_book(): void
    {
        $this->postJson('/api/public/businesses/serenity-spa/bookings', $this->booking())
            ->assertUnauthorized();

        $this->assertSame(0, Booking::query()
            ->count());
    }

    public function test_the_customer_sees_only_their_own_bookings(): void
    {
        $customer = $this->owner();
        $this->bookingBy($customer, ['customer_name' => 'Mine']);
        $this->bookingBy($this->owner(), ['customer_name' => 'Theirs']);
        $this->bookingBy(null, ['customer_name' => 'Guest']);

        $this->actingAs($customer, 'sanctum')
            ->getJson('/api/customer/bookings')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.customerName', 'Mine')
            ->assertJsonPath('data.0.businessName', 'Serenity Spa');
    }

    public function test_open_lists_only_bookings_still_coming_up(): void
    {
        $customer = $this->owner();
        $this->bookingBy($customer, ['status' => Booking::CONFIRMED]);
        $this->bookingBy($customer, ['status' => Booking::COMPLETED]);

        $this->actingAs($customer, 'sanctum')
            ->getJson('/api/customer/bookings?status=open')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', Booking::CONFIRMED);
    }

    public function test_the_dashboard_counts_the_customers_bookings_and_spending(): void
    {
        $customer = $this->owner();
        $this->bookingBy($customer, ['status' => Booking::PENDING, 'total' => 2800]);
        $this->bookingBy($customer, ['status' => Booking::COMPLETED, 'total' => 5000]);
        $this->bookingBy($customer, ['status' => Booking::CANCELLED, 'total' => 1000]);
        $this->bookingBy($this->owner(), ['total' => 9000]);

        $this->actingAs($customer, 'sanctum')
            ->getJson('/api/customer/dashboard')
            ->assertOk()
            ->assertJsonPath('data.bookingsCount', 3)
            ->assertJsonPath('data.openBookingsCount', 1)
            ->assertJsonPath('data.totalSpent', 5000)
            ->assertJsonCount(3, 'data.recentBookings');
    }

    public function test_guests_cannot_open_the_customer_portal(): void
    {
        $this->getJson('/api/customer/bookings')
            ->assertUnauthorized();
    }

    public function test_the_super_admin_sees_only_their_own_conversation_in_the_customer_portal(): void
    {
        $superAdmin = $this->superAdmin();

        $tickets = collect([$superAdmin, $this->owner()])
            ->map(fn (User $user) => SupportTicket::query()
                ->forceCreate([
                    'user_id' => $user->id,
                    'category' => 'bookings',
                    'subject' => 'Booking late',
                    'status' => 'open',
                ]));

        $this->actingAs($superAdmin, 'sanctum')
            ->withHeader('X-Portal', 'customer')
            ->getJson('/api/support-tickets/mine')
            ->assertOk()
            ->assertJsonPath('data.id', $tickets->first()->id);
    }
}
