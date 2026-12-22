<?php

namespace Database\Factories;

use App\Models\Business;
use App\Models\Treatment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Treatment>
 */
class TreatmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition()
    {
        return [
            "business_id" => Business::factory(),
            "name" => fake()->randomElement([
                "Swedish massage",
                "Deep tissue massage",
                "Hot stone massage",
                "Aromatherapy massage",
                "Signature facial",
                "Manicure",
                "Pedicure",
                "Body scrub",
                "Reflexology",
                "Head and shoulder massage",
            ]),
            "description" => fake()->sentence(),
            "price" => fake()->randomElement([1500, 2500, 3500, 4500, 6000]),
            "duration_minutes" => fake()->randomElement([30, 45, 60, 90]),
            "specialists_required" => 1,
            "is_available" => true,
        ];
    }

    /**
     * Switched off, so customers can't book it for now.
     *
     * @return static
     */
    public function minutes(int $minutes)
    {
        return $this->state(fn (array $attributes) => [
            "duration_minutes" => $minutes,
        ]);
    }

    /**
     * Two specialists at once, like a four-hand massage.
     */
    public function forTwo()
    {
        return $this->state(fn (array $attributes) => [
            "specialists_required" => 2,
        ]);
    }

    public function unavailable()
    {
        return $this->state(fn (array $attributes) => [
            "is_available" => false,
        ]);
    }
}
