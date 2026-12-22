<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('businesses', function(Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid("user_id")
                ->constrained()
                ->onUpdate("cascade")
                ->onDelete("cascade");
            $table->string("name");
            $table->string("slug")->unique();
            $table->string("location");
            $table->string("phone");
            $table->text("description")->nullable();
            // Where treatments happen: at the business, at the customer's home,
            // or both. Home visits add the fee, and the specialist's travel
            // time is kept free before and after.
            $table->boolean("offers_on_site")->default(true);
            $table->boolean("offers_home_visits")->default(false);
            $table->decimal("home_visit_fee", 12, 2)->default(0);
            $table->unsignedSmallInteger("home_visit_travel_minutes")->default(30);
            // "customer": customers pick their specialist (or anyone free).
            // "assigned": the business's free specialists are assigned for them.
            $table->string("specialist_selection")->default("customer");
            // Shown to customers before they book. They can cancel a booking
            // themselves until this many hours before it starts.
            $table->text("cancellation_policy")->nullable();
            $table->unsignedSmallInteger("cancellation_notice_hours")->default(24);
            $table->boolean("is_open")->default(true);
            // Working days and hours by day ("mon" to "sun"), each
            // {"open": "08:00", "close": "20:00"} or null for a day off.
            // Null for no set hours: open whenever is_open is on.
            $table->json("opening_hours")->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('businesses');
    }
};
