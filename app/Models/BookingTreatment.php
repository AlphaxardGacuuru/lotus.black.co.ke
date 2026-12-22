<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * One treatment on a booking. The name, price and duration are copied from
 * the treatment when booking, so later changes don't rewrite past bookings.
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
    ];

    protected $casts = [
        "price" => "float",
        "duration_minutes" => "integer",
        "specialists_required" => "integer",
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
}
