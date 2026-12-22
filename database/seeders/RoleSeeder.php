<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $roles = collect([
            "Super Admin",
            "Admin",
            "Business Manager",
            "Services Manager",
            "Bookings Manager",
            "Receptionist",
            "Specialist",
        ]);

        $roles->each(function($role) {
            Role::updateOrCreate(
                ["name" => $role],
                ["guard_name" => "web"]
            );
        });
    }
}
