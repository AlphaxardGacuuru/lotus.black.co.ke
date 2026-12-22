<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\Business;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition()
    {
        $subtotal = fake()->randomElement([1500, 2500, 4000, 6500]);
        $startsAt = now()
            ->addDays(fake()->numberBetween(1, 14))
            ->setTime(fake()->numberBetween(9, 17), fake()->randomElement([0, 30]));

        return [
            "business_id" => Business::factory(),
            "number" => fn (array $attributes) => (Booking::query()
                ->where("business_id", $attributes["business_id"])
                ->max("number") ?? 0) + 1,
            "customer_name" => fake()->name(),
            "customer_phone" => "07" . fake()->numerify("########"),
            "customer_email" => fake()->safeEmail(),
            "visit_type" => Booking::ON_SITE,
            "address" => null,
            "notes" => null,
            "starts_at" => $startsAt,
            "ends_at" => $startsAt
                ->copy()
                ->addHour(),
            "status" => Booking::PENDING,
            "payment_method" => fake()->randomElement(Booking::PAYMENT_METHODS),
            "subtotal" => $subtotal,
            "home_visit_fee" => 0,
            "total" => $subtotal,
        ];
    }

    /**
     * A booking on the given business, numbered after its last booking.
     *
     * @return static
     */
    public function forBusiness(Business $business)
    {
        return $this->state(fn (array $attributes) => [
            "business_id" => $business->id,
        ]);
    }

    /**
     * @return static
     */
    /**
     * Starting then, for `$minutes`.
     */
    public function at(\DateTimeInterface $startsAt, int $minutes = 60)
    {
        return $this->state(fn (array $attributes) => [
            "starts_at" => $startsAt,
            "ends_at" => CarbonImmutable::instance($startsAt)
                ->addMinutes($minutes),
        ]);
    }

    public function homeVisit(string $address = "Kileleshwa, Othaya Rd")
    {
        return $this->state(fn (array $attributes) => [
            "visit_type" => Booking::HOME_VISIT,
            "address" => $address,
        ]);
    }

    public function status(string $status)
    {
        return $this->state(fn (array $attributes) => [
            "status" => $status,
        ]);
    }
}
