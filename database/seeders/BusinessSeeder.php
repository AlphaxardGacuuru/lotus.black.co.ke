<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\Business;
use App\Models\Treatment;
use App\Models\User;
use App\Models\UserBusiness;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Database\Seeder;

class BusinessSeeder extends Seeder
{
    /**
     * A few businesses with treatments, specialists and some bookings with them,
     * for local development.
     *
     * @return void
     */
    public function run()
    {
        User::query()
            ->whereNotIn("email", [
                "al@lotus.black.co.ke",
                "alphaxardgacuuru47@gmail.com",
            ])
            ->limit(3)
            ->get()
            ->each(fn (User $user) => Business::factory()
                ->homeVisits()
                ->has(Treatment::factory()->count(8))
                ->has(UserBusiness::factory()->specialist()->count(3), "userBusinesses")
                ->create([
                    "user_id" => $user->id,
                    "cancellation_policy" => "Cancel at least 24 hours ahead. Late cancellations and no-shows may be charged half the treatment.",
                ]))
            ->each(fn (User $user) => $user
                ->businesses
                ->each(fn (Business $business) => Booking::factory()
                    ->count(5)
                    ->forBusiness($business)
                    ->sequence(fn (Sequence $sequence) => ["number" => $sequence->index + 1])
                    ->create()
                    ->each(fn (Booking $booking) => $booking
                        ->specialists()
                        ->attach($business
                            ->specialists()
                            ->inRandomOrder()
                            ->value("user_id")))));
    }
}
