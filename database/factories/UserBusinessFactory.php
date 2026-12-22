<?php

namespace Database\Factories;

use App\Models\Business;
use App\Models\User;
use App\Models\UserBusiness;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserBusiness>
 */
class UserBusinessFactory extends Factory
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
            "business_id" => Business::factory(),
            "type" => "staff",
            "is_specialist" => false,
        ];
    }

    /**
     * Booked for treatments, working the business's hours unless given others.
     *
     * @param  array<string, array{open: string, close: string}|null>|null  $workingHours
     */
    public function specialist(?array $workingHours = null)
    {
        return $this->state(fn (array $attributes) => [
            "is_specialist" => true,
            "working_hours" => $workingHours,
        ]);
    }
}
