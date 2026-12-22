<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Time a specialist can't be booked: leave, a sick day, an appointment.
 */
class SpecialistTimeOff extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        "starts_at",
        "ends_at",
        "reason",
    ];

    protected $casts = [
        "starts_at" => "datetime",
        "ends_at" => "datetime",
    ];

    /*
     * Relationships
     */

    public function userBusiness()
    {
        return $this->belongsTo(UserBusiness::class);
    }
}
