<?php

namespace Tests\Feature\Businesses;

use App\Models\Business;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * A business is open when its switch is on and it's within that day's
 * hours (Nairobi time); without set hours the switch alone decides.
 */
class OpeningHoursTest extends TestCase
{
    use CreatesBusinesses, RefreshDatabase;

    /** Weekdays 08:00 to 20:00, Saturday into the night, Sunday off. */
    private const HOURS = [
        'mon' => ['open' => '08:00', 'close' => '20:00'],
        'tue' => ['open' => '08:00', 'close' => '20:00'],
        'wed' => ['open' => '08:00', 'close' => '20:00'],
        'thu' => ['open' => '08:00', 'close' => '20:00'],
        'fri' => ['open' => '08:00', 'close' => '20:00'],
        'sat' => ['open' => '18:00', 'close' => '02:00'],
        'sun' => null,
    ];

    private function businessWithHours(array $attributes = []): Business
    {
        return $this->businessFor($this->owner(), [
            'opening_hours' => self::HOURS,
            'is_open' => true,
            ...$attributes,
        ]);
    }

    public function test_open_only_within_the_days_hours(): void
    {
        $business = $this->businessWithHours();

        // Monday 14 December 2026.
        $this->assertTrue($business->isOpenNow(Carbon::parse('2026-12-14 12:00')));
        $this->assertFalse($business->isOpenNow(Carbon::parse('2026-12-14 07:59')));
        $this->assertFalse($business->isOpenNow(Carbon::parse('2026-12-14 20:00')));
        $this->assertFalse($business->isOpenNow(Carbon::parse('2026-12-20 12:00')), 'Sunday is a day off');
    }

    public function test_hours_can_run_past_midnight(): void
    {
        $business = $this->businessWithHours();

        $this->assertTrue($business->isOpenNow(Carbon::parse('2026-12-19 23:30')), 'Saturday night');
        $this->assertTrue($business->isOpenNow(Carbon::parse('2026-12-20 01:30')), 'early Sunday, still Saturday night');
        $this->assertFalse($business->isOpenNow(Carbon::parse('2026-12-20 02:00')));
    }

    public function test_the_switch_closes_it_whatever_the_hours(): void
    {
        $business = $this->businessWithHours(['is_open' => false]);

        $this->assertFalse($business->isOpenNow(Carbon::parse('2026-12-14 12:00')));
        $this->assertNull($business->opensAt(Carbon::parse('2026-12-14 07:00')));
    }

    public function test_without_hours_the_switch_decides(): void
    {
        $business = $this->businessFor($this->owner(), ['opening_hours' => null, 'is_open' => true]);

        $this->assertTrue($business->isOpenNow(Carbon::parse('2026-12-20 03:00')));
    }

    public function test_it_says_when_it_next_opens(): void
    {
        $business = $this->businessWithHours();

        $this->assertSame('2026-12-14 08:00', $business->opensAt(Carbon::parse('2026-12-14 06:00'))->format('Y-m-d H:i'));
        $this->assertSame('2026-12-15 08:00', $business->opensAt(Carbon::parse('2026-12-14 21:00'))->format('Y-m-d H:i'));
        $this->assertSame('2026-12-21 08:00', $business->opensAt(Carbon::parse('2026-12-20 03:00'))->format('Y-m-d H:i'), 'Sunday off, so Monday');
    }

    public function test_an_owner_sets_the_hours(): void
    {
        $owner = $this->owner();
        $business = $this->businessFor($owner);

        $this->actingAs($owner, 'sanctum')
            ->putJson("/api/businesses/{$business->id}", ['openingHours' => self::HOURS])
            ->assertOk()
            ->assertJsonPath('data.openingHours.mon.open', '08:00')
            ->assertJsonPath('data.openingHours.sun', null)
            ->assertJsonPath('data.isOpen', true);

        $this->actingAs($owner, 'sanctum')
            ->putJson("/api/businesses/{$business->id}", ['openingHours' => null])
            ->assertOk()
            ->assertJsonPath('data.openingHours', null);
    }

    public function test_hours_must_be_times(): void
    {
        $owner = $this->owner();
        $business = $this->businessFor($owner);

        $this->actingAs($owner, 'sanctum')
            ->putJson("/api/businesses/{$business->id}", ['openingHours' => [
                'mon' => ['open' => '8am', 'close' => '08:00'],
                'tue' => ['open' => '09:00', 'close' => '09:00'],
                'funday' => null,
            ]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['openingHours', 'openingHours.mon.open', 'openingHours.tue.close']);
    }

    public function test_customers_cannot_book_when_the_business_is_closed(): void
    {
        // Sunday 20 December 2026, a day off.
        Carbon::setTestNow('2026-12-20 12:00');
        $business = $this->businessWithHours();
        $treatment = $this->treatmentFor($business, ['duration_minutes' => 60]);
        $this->specialistOn($business);

        $this
            ->getJson("/api/public/businesses/{$business->id}")
            ->assertOk()
            ->assertJsonPath('data.isOpen', false)
            ->assertJsonPath('data.opensAt', '2026-12-21T08:00:00+03:00');

        $this
            ->getJson("/api/public/businesses/{$business->id}/availability?date=2026-12-20&treatmentIds[]={$treatment->id}")
            ->assertOk()
            ->assertJsonCount(0, 'data.slots');

        $book = fn (string $startsAt) => $this
            ->actingAs($this->owner(), 'sanctum')
            ->postJson("/api/public/businesses/{$business->id}/bookings", [
                'customerPhone' => '0712345678',
                'paymentMethod' => 'cash',
                'startsAt' => $startsAt,
                'treatmentIds' => [$treatment->id],
                'terms' => true,
            ]);

        $book('2026-12-20T15:00:00+03:00')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['startsAt']);

        // Saturday runs 18:00 to 02:00: an hour from 01:00 runs past closing.
        $book('2026-12-26T01:00:00+03:00')
            ->assertUnprocessable();

        $book('2026-12-21T10:00:00+03:00')
            ->assertCreated();
    }
}
