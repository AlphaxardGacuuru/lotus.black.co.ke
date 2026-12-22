<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Permission\Traits\HasRoles;

class UserBusiness extends Model
{
    use HasFactory, HasRoles, HasUuids;

    protected string $guard_name = 'web';

    protected $casts = [
        "is_specialist" => "boolean",
        "working_hours" => "array",
    ];

    /**
     * Get the name of the guard associated with the user model.
     */
    public function getDefaultGuardName(): string
    {
        return 'web';
    }

    protected function updatedAt(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => Carbon::parse($value)->format('d M Y'),
        );
    }

    protected function createdAt(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => Carbon::parse($value)->format('d M Y'),
        );
    }

    /*
     * Relationships
     */

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    /**
     * The treatments a specialist listed. None listed means every treatment.
     */
    public function treatments()
    {
        return $this->belongsToMany(Treatment::class, "specialist_treatments")
            ->withTimestamps();
    }

    public function timeOffs()
    {
        return $this->hasMany(SpecialistTimeOff::class)
            ->orderBy("starts_at");
    }

    /*
     * Custom functions
     */

    /**
     * Whether the specialist does every one of the treatments.
     *
     * @param  iterable<int, string>  $treatmentIds
     */
    public function doesTreatments(iterable $treatmentIds): bool
    {
        $listed = $this
            ->treatments
            ->modelKeys();

        return $listed === [] || collect($treatmentIds)
            ->diff($listed)
            ->isEmpty();
    }

    /**
     * The specialist's hours on the day: their own, or the business's when they
     * haven't set any. Null for a day off.
     *
     * @return array{open: string, close: string}|null
     */
    public function hoursOn(CarbonInterface $day): ?array
    {
        return $this->working_hours === null
            ? $this->business->bookingHoursOn($day)
            : $this->working_hours[Business::DAYS[$day->dayOfWeekIso - 1]] ?? null;
    }
}
