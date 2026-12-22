<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // The treatments a specialist does. A specialist with none listed does
        // every treatment at their business.
        Schema::create('specialist_treatments', function(Blueprint $table) {
            $table->foreignUuid('user_business_id')
                ->constrained()
                ->onUpdate('cascade')
                ->onDelete('cascade');
            $table->foreignUuid('treatment_id')
                ->constrained()
                ->onUpdate('cascade')
                ->onDelete('cascade');
            $table->timestamps();

            $table->primary(['user_business_id', 'treatment_id']);
        });

        // Leave, sick days and other time a specialist can't be booked.
        Schema::create('specialist_time_offs', function(Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_business_id')
                ->constrained()
                ->onUpdate('cascade')
                ->onDelete('cascade');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('reason')->nullable();
            $table->timestamps();

            $table->index(['user_business_id', 'starts_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('specialist_time_offs');
        Schema::dropIfExists('specialist_treatments');
    }
};
