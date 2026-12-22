<?php

namespace Database\Factories;

use App\Models\Business;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Business>
 */
class BusinessFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition()
    {
        return [
            "user_id" => User::factory(),
            "name" => fake()->randomElement(["Serenity", "Amani", "Utulivu", "Lotus", "Zuri"]) . " Spa " . fake()->firstName(),
            "location" => fake()->streetName(),
            "phone" => "07" . fake()->numerify("########"),
            "description" => fake()->sentence(),
            "offers_on_site" => true,
            "offers_home_visits" => false,
            "home_visit_fee" => fake()->randomElement([0, 500, 1000]),
            "is_open" => true,
        ];
    }

    /**
     * A business not taking bookings.
     *
     * @return static
     */
    public function homeVisits(float $fee = 500)
    {
        return $this->state(fn (array $attributes) => [
            "offers_home_visits" => true,
            "home_visit_fee" => $fee,
        ]);
    }

    public function closed()
    {
        return $this->state(fn (array $attributes) => [
            "is_open" => false,
        ]);
    }
}
