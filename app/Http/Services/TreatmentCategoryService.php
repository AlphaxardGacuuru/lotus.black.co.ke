<?php

namespace App\Http\Services;

use App\Http\Resources\TreatmentCategoryResource;
use App\Http\Resources\TreatmentResource;
use App\Models\Business;
use App\Models\Treatment;
use App\Models\TreatmentCategory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class TreatmentCategoryService extends Service
{
    /**
     * A business's whole menu as the owner arranged it: its categories in
     * booking with their items and subcategories, then the items without a
     * category.
     */
    public function index(Business $business): AnonymousResourceCollection
    {
        $categories = $business
            ->treatmentCategories()
            ->topLevel()
            ->with([
                "treatments.treatmentCategory:id,name",
                "treatments.specialists:id",
                "subcategories.treatments.treatmentCategory:id,name",
                "subcategories.treatments.specialists:id",
            ])
            ->get();

        $uncategorised = $business
            ->treatments()
            ->with("specialists:id")
            ->whereNull("treatment_category_id")
            ->orderBy("position")
            ->get();

        return TreatmentCategoryResource::collection($categories)
            ->additional(["uncategorised" => TreatmentResource::collection($uncategorised)]);
    }

    /**
     * @return array{0: bool, 1: string, 2: TreatmentCategory}
     */
    public function store(Business $business, string $name, ?TreatmentCategory $parent = null): array
    {
        $treatmentCategory = $this->resolve($business, $name, $parent);

        return [true, $treatmentCategory->name . " Added to the Services", $treatmentCategory];
    }

    /**
     * Rename it or switch it on or off.
     *
     * @return array{0: bool, 1: string, 2: TreatmentCategory}
     */
    public function update(Request $request, TreatmentCategory $treatmentCategory): array
    {
        $treatmentCategory->name = $request->has("name")
            ? self::clean($request->input("name"))
            : $treatmentCategory->name;
        $treatmentCategory->is_available = $request->has("isAvailable")
            ? $request->boolean("isAvailable")
            : $treatmentCategory->is_available;

        $saved = $treatmentCategory->save();

        return [$saved, $treatmentCategory->name . " Updated Successfully", $treatmentCategory];
    }

    /**
     * Its items, and those of its subcategories (which go with it), stay on
     * the menu without a category, after the ones already there.
     *
     * @return array{0: bool, 1: string, 2: TreatmentCategory}
     */
    public function destroy(TreatmentCategory $treatmentCategory): array
    {
        $deleted = DB::transaction(function() use ($treatmentCategory): bool {
            $next = $treatmentCategory
                ->business
                ->treatments()
                ->whereNull("treatment_category_id")
                ->max("position") + 1;

            Treatment::query()
                ->whereIn("treatment_category_id", $treatmentCategory
                    ->subcategories()
                    ->pluck("id")
                    ->push($treatmentCategory->id))
                ->orderBy("position")
                ->get()
                ->each(function(Treatment $treatment, int $index) use ($next): void {
                    $treatment->treatment_category_id = null;
                    $treatment->position = $next + $index;
                    $treatment->save();
                });

            return (bool) $treatmentCategory->delete();
        });

        return [$deleted, $treatmentCategory->name . " Removed from the Services", $treatmentCategory];
    }

    /**
     * Put the business's categories in the given order.
     *
     * @param  array<int, string>  $ids
     */
    public function reorder(Business $business, array $ids): void
    {
        DB::transaction(fn () => collect($ids)
            ->values()
            ->each(fn (string $id, int $position) => $business
                ->treatmentCategories()
                ->whereKey($id)
                ->update(["position" => $position])));
    }

    /**
     * The category with this name, whatever its case, among the business's
     * top-level categories (or the parent's subcategories), or a new one at
     * the end of them.
     */
    public function resolve(Business $business, ?string $name, ?TreatmentCategory $parent = null): ?TreatmentCategory
    {
        $name = self::clean($name);

        if (! $name) {
            return null;
        }

        $siblings = fn () => TreatmentCategory::query()
            ->where("business_id", $business->id)
            ->where("parent_id", $parent?->id);

        return $siblings()
            ->whereRaw("LOWER(name) = ?", [mb_strtolower($name)])
            ->first() ?? TreatmentCategory::query()
            ->forceCreate([
                "business_id" => $business->id,
                "parent_id" => $parent?->id,
                "name" => $name,
                "position" => $siblings()->max("position") + 1,
            ]);
    }

    /**
     * " massages  " becomes "Massages".
     */
    public static function clean(?string $name): string
    {
        return str($name)
            ->squish()
            ->ucfirst()
            ->toString();
    }
}
