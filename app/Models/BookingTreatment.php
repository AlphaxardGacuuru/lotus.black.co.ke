<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One treatment on a booking. The name, price and duration are copied from
 * the treatment when booking, so later changes don't rewrite past bookings.
 * A booking's treatments run one after another, each with its own time and
 * the specialists doing it.
 */
class BookingTreatment extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        "treatment_id",
        "name",
        "price",
        "duration_minutes",
        "specialists_required",
        "starts_at",
        "ends_at",
    ];

    protected $casts = [
        "price" => "float",
        "duration_minutes" => "integer",
        "specialists_required" => "integer",
        "starts_at" => "datetime",
        "ends_at" => "datetime",
    ];

    /*
     * Relationships
     */

    public function booking()
    {
        return $this->belongsTo(Booking::class);
    }

    public function treatment()
    {
        return $this->belongsTo(Treatment::class);
    }

    /**
     * The specialists doing this treatment, as users so past bookings keep
     * them after they leave the business.
     */
    public function specialists()
    {
        return $this->belongsToMany(User::class, "booking_treatment_specialists")
            ->withTimestamps();
    }

    /*
     * Custom functions
     */

    /**
     * When its specialists are held from and until: the treatment, plus the
     * business's travel time either side of a home visit.
     *
     * @return array{0: CarbonInterface, 1: CarbonInterface}
     */
    public function blockedWindow(): array
    {
        $travel = $this->booking->isHomeVisit() ? $this->booking->business->home_visit_travel_minutes : 0;

        return [
            $this->starts_at
                ->copy()
                ->subMinutes($travel),
            $this->ends_at
                ->copy()
                ->addMinutes($travel),
        ];
    }
}
