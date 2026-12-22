<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A heading on a business's services (Massages, Facials, Nails), or a
 * subcategory under one (Massages → Deep tissue), one level deep. Switching
 * one off hides every treatment in it, and in its subcategories.
 */
class TreatmentCategory extends Model
{
    use HasFactory, HasUuids;

    /**
     * The table's defaults, so a category that was just created has them too.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        "position" => 0,
        "is_available" => true,
    ];

    protected $casts = [
        "position" => "integer",
        "is_available" => "boolean",
    ];

    /*
     * Relationships
     */

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function treatments()
    {
        return $this->hasMany(Treatment::class)
            ->orderBy("position");
    }

    public function parent()
    {
        return $this->belongsTo(TreatmentCategory::class, "parent_id");
    }

    public function subcategories()
    {
        return $this->hasMany(TreatmentCategory::class, "parent_id")
            ->orderBy("position");
    }

    /*
     * Scopes
     */

    /**
     * Categories on the businesses the user owns or is staff on (every
     * category for the Super Admin).
     *
     * @param  Builder<TreatmentCategory>  $query
     */
    public function scopeAccessibleBy(Builder $query, User $user): void
    {
        $query->whereIn("treatment_categories.business_id", Business::query()
            ->accessibleBy($user)
            ->select("businesses.id"));
    }

    /**
     * Categories customers can see: switched on, and under a category
     * that's switched on.
     *
     * @param  Builder<TreatmentCategory>  $query
     */
    public function scopeAvailable(Builder $query): void
    {
        $query
            ->where("treatment_categories.is_available", true)
            ->where(fn (Builder $query) => $query
                ->whereNull("treatment_categories.parent_id")
                ->orWhereHas("parent", fn (Builder $query) => $query->where("is_available", true)));
    }

    /**
     * Headings at the top of the menu, not subcategories.
     *
     * @param  Builder<TreatmentCategory>  $query
     */
    public function scopeTopLevel(Builder $query): void
    {
        $query->whereNull("treatment_categories.parent_id");
    }
}
