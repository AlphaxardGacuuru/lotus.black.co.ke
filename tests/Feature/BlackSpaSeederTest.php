<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Treatment;
use App\Models\UserBusiness;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\BlackSpaSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Black Spa, the business shown to clients, seeded in production.
 */
class BlackSpaSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_seeds_black_spa_with_staff_categories_and_services(): void
    {
        $this->seed([RoleSeeder::class, AdminUserSeeder::class, BlackSpaSeeder::class, BlackSpaSeeder::class]);

        $business = Business::query()
            ->where("slug", "black-spa")
            ->sole();

        $this->assertSame("alphaxardgacuuru47@gmail.com", $business->user->email);

        $staff = $business
            ->userBusinesses()
            ->with("user")
            ->get();

        $this->assertCount(9, $staff);
        $this->assertCount(7, $staff->where("is_specialist", true));
        $staff->each(fn (UserBusiness $member) => $this->assertStringStartsWith("https://images.unsplash.com/", $member->user->avatar));
        $this->assertCount(9, $staff->pluck("user.avatar")->unique());
        $this->assertEqualsCanonicalizing(["Receptionist", "Bookings Manager"], $staff->firstWhere("user.name", "Faith Atieno")->getRoleNames()->all());

        $this->assertSame(7, $business->treatmentCategories()->whereNull("parent_id")->count());
        $this->assertGreaterThan(10, $business->treatmentCategories()->whereNotNull("parent_id")->count());

        $treatments = $business
            ->treatments()
            ->with("specialists")
            ->get();

        $this->assertGreaterThanOrEqual(35, $treatments->count());
        $treatments->each(function (Treatment $treatment) {
            $this->assertStringStartsWith("https://images.unsplash.com/", $treatment->image);
            $this->assertNotEmpty($treatment->image_credit["name"]);
            $this->assertStringContainsString("utm_source=black_lotus", $treatment->image_credit["url"]);
            $this->assertGreaterThanOrEqual($treatment->specialists_required, $treatment->specialists->count(), $treatment->name);
        });
    }

    public function test_customers_can_book_a_manicure(): void
    {
        $this->seed([RoleSeeder::class, AdminUserSeeder::class, BlackSpaSeeder::class]);

        $manicure = Treatment::query()
            ->where("name", "Classic Manicure")
            ->sole();

        $this->getJson("/api/public/businesses/black-spa/availability?" . http_build_query([
            "date" => now()
                ->next("Tuesday")
                ->toDateString(),
            "treatmentIds" => [$manicure->id],
        ]))
            ->assertOk()
            ->assertJsonPath("data.slots.0.time", "08:00");
    }
}
