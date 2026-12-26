<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Treatment extends Model
{
    use HasFactory, HasUuids;

    /**
     * The table's defaults, so an item that was just created has them too.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        "is_available" => true,
        "duration_minutes" => 60,
        "specialists_required" => 1,
    ];

    protected $casts = [
        "price" => "float",
        "duration_minutes" => "integer",
        "specialists_required" => "integer",
        "position" => "integer",
        "is_available" => "boolean",
        "image_credit" => "array",
    ];

    /**
     * The name a booking line gets: "Massage · Deep tissue" for Deep tissue
     * in the Massage subcategory, so the business knows which one it is.
     */
    public function bookingName(): string
    {
        return $this->treatmentCategory?->parent_id
            ? $this->treatmentCategory->name . " · " . $this->name
            : $this->name;
    }

    /**
     * Where the photo is served from, or null without one: our storage for
     * an upload, Unsplash for a photo picked from there.
     */
    public function imageUrl(): ?string
    {
        return match (true) {
            ! $this->image => null,
            $this->hasStoredImage() => "/storage/" . $this->image,
            default => $this->image,
        };
    }

    /**
     * Whether the photo is a file we keep (an upload), not a link.
     */
    public function hasStoredImage(): bool
    {
        return $this->image && ! str($this->image)->startsWith("https://");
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

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function treatmentCategory()
    {
        return $this->belongsTo(TreatmentCategory::class);
    }

    /**
     * The specialists who do this service. None listed means any of the
     * business's specialists do it (isDoneBy()). Staff who stopped being
     * specialists don't count.
     */
    public function specialists()
    {
        return $this->belongsToMany(UserBusiness::class, "specialist_treatments")
            ->where("user_businesses.is_specialist", true)
            ->withTimestamps();
    }

    /*
     * Scopes
     */

    /**
     * Treatments on the businesses the user owns or is staff on (every item for the
     * Super Admin).
     *
     * @param  Builder<Treatment>  $query
     */
    public function scopeAccessibleBy(Builder $query, User $user): void
    {
        $query->whereIn("treatments.business_id", Business::query()
            ->accessibleBy($user)
            ->select("businesses.id"));
    }

    /**
     * Treatments customers can book right now: switched on, and not in a
     * category that's switched off.
     *
     * @param  Builder<Treatment>  $query
     */
    public function scopeAvailable(Builder $query): void
    {
        $query
            ->where("treatments.is_available", true)
            ->where(fn (Builder $query) => $query
                ->whereNull("treatments.treatment_category_id")
                ->orWhereHas("treatmentCategory", fn (Builder $query) => $query->available()));
    }

    /*
     * Custom functions
     */

    /**
     * Whether the specialist does this service: they're linked to it, or
     * nobody is.
     */
    public function isDoneBy(UserBusiness $specialist): bool
    {
        return $this->specialists->isEmpty() || $this->specialists->contains($specialist);
    }
}
