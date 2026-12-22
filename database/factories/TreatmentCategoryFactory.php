<?php

namespace Database\Factories;

use App\Models\Business;
use App\Models\TreatmentCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TreatmentCategory>
 */
class TreatmentCategoryFactory extends Factory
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
            "name" => fake()->unique()->randomElement([
                "Massages",
                "Facials",
                "Nails",
                "Body treatments",
                "Packages",
                "Hair",
            ]),
            "position" => 0,
            "is_available" => true,
        ];
    }
}
