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
        Schema::create('bookings', function(Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('business_id')
                ->constrained()
                ->onUpdate('cascade')
                ->onDelete('cascade');
            // The signed-in customer who made the booking.
            $table->foreignUuid('user_id')
                ->nullable()
                ->constrained()
                ->onUpdate('cascade')
                ->nullOnDelete();
            $table->unsignedBigInteger('number');
            $table->string('customer_name');
            $table->string('customer_phone');
            $table->string('customer_email')->nullable();
            // At the business ("on_site") or at the customer's ("home_visit"),
            // where the address is.
            $table->string('visit_type')->default('on_site');
            $table->string('address')->nullable();
            $table->text('notes')->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('status')->default('pending');
            $table->string('payment_method')->default('cash');
            $table->decimal('subtotal', 12, 2);
            $table->decimal('home_visit_fee', 12, 2)->default(0);
            // The platform's (the super admin's setting when it was booked).
            $table->decimal('service_fee', 12, 2)->default(0);
            $table->decimal('total', 12, 2);
            $table->timestamp('paid_at')->nullable();
            // Who moved the booking through each step, and when: confirmed it,
            // started the treatment, completed it, cancelled it or marked the
            // customer a no-show, and who last marked it paid.
            foreach (['confirmed', 'started', 'completed', 'cancelled', 'no_show', 'paid'] as $step) {
                if ($step !== 'paid') {
                    $table->timestamp("{$step}_at")->nullable();
                }

                $table->foreignUuid("{$step}_by")
                    ->nullable()
                    ->constrained('users')
                    ->onUpdate('cascade')
                    ->nullOnDelete();
            }
            // Reminders sent: the day before, and shortly before it starts.
            $table->timestamp('reminded_day_before_at')->nullable();
            $table->timestamp('reminded_soon_at')->nullable();
            $table->timestamps();

            $table->unique(['business_id', 'number']);
            $table->index(['business_id', 'status']);
            $table->index(['business_id', 'starts_at']);
        });

        Schema::create('booking_treatments', function(Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('booking_id')
                ->constrained()
                ->onUpdate('cascade')
                ->onDelete('cascade');
            $table->foreignUuid('treatment_id')
                ->nullable()
                ->constrained()
                ->onUpdate('cascade')
                ->nullOnDelete();
            $table->string('name');
            $table->decimal('price', 12, 2);
            $table->unsignedSmallInteger('duration_minutes');
            $table->unsignedTinyInteger('specialists_required')->default(1);
            // A booking's treatments run one after another, each in its own slot.
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->timestamps();
        });

        // The specialists doing each treatment on a booking.
        Schema::create('booking_treatment_specialists', function(Blueprint $table) {
            $table->foreignUuid('booking_treatment_id')
                ->constrained()
                ->onUpdate('cascade')
                ->onDelete('cascade');
            $table->foreignUuid('user_id')
                ->constrained()
                ->onUpdate('cascade')
                ->onDelete('cascade');
            $table->timestamps();

            $table->primary(['booking_treatment_id', 'user_id']);
        });

        // Everyone booked on any of a booking's treatments, for filtering
        // and the calendar's columns.
        Schema::create('booking_specialists', function(Blueprint $table) {
            $table->foreignUuid('booking_id')
                ->constrained()
                ->onUpdate('cascade')
                ->onDelete('cascade');
            $table->foreignUuid('user_id')
                ->constrained()
                ->onUpdate('cascade')
                ->onDelete('cascade');
            $table->timestamps();

            $table->primary(['booking_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('booking_specialists');
        Schema::dropIfExists('booking_treatment_specialists');
        Schema::dropIfExists('booking_treatments');
        Schema::dropIfExists('bookings');
    }
};
