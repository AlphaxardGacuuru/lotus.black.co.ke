<?php

namespace App\Http\Services;

use App\Http\Resources\TreatmentResource;
use App\Models\Business;
use App\Models\Treatment;
use App\Models\TreatmentCategory;
use App\Models\UserBusiness;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class TreatmentService extends Service
{
    /**
     * Fields the forms send, keyed by request name, with their columns.
     *
     * @var array<string, string>
     */
    protected const FIELDS = [
        "name" => "name",
        "description" => "description",
        "price" => "price",
        "durationMinutes" => "duration_minutes",
        "specialistsRequired" => "specialists_required",
        "isAvailable" => "is_available",
    ];

    public function __construct(
        protected TreatmentCategoryService $treatmentCategoryService,
        protected TemporaryUploadService $temporaryUploadService,
        protected TreatmentPhotoService $treatmentPhotoService,
    ) {
        parent::__construct();
    }

    /**
     * Menu items on the businesses the user manages, in menu booking, filtered
     * by `businessId`, `search`, `treatmentCategoryId` and `isAvailable`.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $treatments = Treatment::query()
            ->accessibleBy($request->user())
            ->with(["business:id,name", "treatmentCategory:id,name", "specialists:id"])
            ->when(
                $request->filled("businessId") && $request->input("businessId") !== "All",
                fn (Builder $query) => $query->where("business_id", $request->input("businessId"))
            )
            ->when(
                $request->filled("search"),
                fn (Builder $query) => $query->where("name", "LIKE", "%" . $request->input("search") . "%")
            )
            ->when(
                $request->filled("treatmentCategoryId"),
                fn (Builder $query) => $query->where("treatment_category_id", $request->input("treatmentCategoryId"))
            )
            ->when(
                $request->filled("isAvailable"),
                fn (Builder $query) => $query->where("is_available", $request->boolean("isAvailable"))
            )
            ->orderBy(TreatmentCategory::query()
                ->select("position")
                ->whereColumn("treatment_categories.id", "treatments.treatment_category_id"))
            ->orderBy("position")
            ->paginate(min(max($request->integer("perPage", 20), 1), 100))
            ->withQueryString();

        return TreatmentResource::collection($treatments);
    }

    /**
     * @return array{0: bool, 1: string, 2: Treatment}
     */
    public function store(Request $request, Business $business): array
    {
        $treatment = new Treatment;
        $treatment->business_id = $business->id;
        $this->fill($treatment, $request);
        $this->placeInCategory($treatment, $request);
        $this->attachImage($treatment, $request);

        $saved = $treatment->save();
        $this->syncSpecialists($treatment, $request);

        return [$saved, $treatment->name . " Added to the Services", $treatment->load(["treatmentCategory:id,name", "specialists:id"])];
    }

    /**
     * Update the fields that were sent.
     *
     * @return array{0: bool, 1: string, 2: Treatment}
     */
    public function update(Request $request, Treatment $treatment): array
    {
        $this->fill($treatment, $request);

        if ($request->hasAny(["treatmentCategoryId", "category"])) {
            $this->placeInCategory($treatment, $request);
        }

        $this->attachImage($treatment, $request);

        $saved = $treatment->save();
        $this->syncSpecialists($treatment, $request);

        return [$saved, $treatment->name . " Updated Successfully", $treatment->load(["treatmentCategory:id,name", "specialists:id"])];
    }

    /**
     * A copy straight after the original, with its own copy of the photo,
     * switched off until the owner has changed what makes it different.
     *
     * @return array{0: bool, 1: string, 2: Treatment}
     */
    public function duplicate(Treatment $treatment): array
    {
        $copy = DB::transaction(function() use ($treatment): Treatment {
            Treatment::query()
                ->where("business_id", $treatment->business_id)
                ->where("treatment_category_id", $treatment->treatment_category_id)
                ->where("position", ">", $treatment->position)
                ->increment("position");

            return tap($treatment->replicate(), function(Treatment $copy) use ($treatment): void {
                $copy->name = Str::limit($treatment->name . " (copy)", 255, "");
                $copy->position = $treatment->position + 1;
                $copy->is_available = false;
                $copy->image = $this->copyImage($treatment);
                $copy->save();
                $copy
                    ->specialists()
                    ->attach($treatment
                        ->specialists()
                        ->pluck("user_businesses.id"));
            });
        });

        return [true, $copy->name . " Added to the Services", $copy->load(["treatmentCategory:id,name", "specialists:id"])];
    }

    /**
     * Put the given items in this booking, in this category (or none), so a
     * drag into another category moves the item too.
     *
     * @param  array<int, string>  $ids
     */
    public function reorder(Business $business, ?TreatmentCategory $treatmentCategory, array $ids): void
    {
        DB::transaction(fn () => collect($ids)
            ->values()
            ->each(fn (string $id, int $position) => $business
                ->treatments()
                ->whereKey($id)
                ->update([
                    "treatment_category_id" => $treatmentCategory?->id,
                    "position" => $position,
                ])));
    }

    /**
     * Past bookings keep the item's name and price (booking_treatments copies them).
     *
     * @return array{0: bool, 1: string, 2: Treatment}
     */
    public function destroy(Treatment $treatment): array
    {
        $deleted = (bool) $treatment->delete();

        if ($deleted && $treatment->hasStoredImage()) {
            Storage::disk("public")->delete($treatment->image);
        }

        return [$deleted, $treatment->name . " Removed from the Services", $treatment];
    }

    /**
     * The specialists who do the treatment, when sent: only its business's.
     * None means any of them do it.
     */
    protected function syncSpecialists(Treatment $treatment, Request $request): void
    {
        if (! $request->has("specialistIds")) {
            return;
        }

        $treatment
            ->specialists()
            ->sync(UserBusiness::query()
                ->where("business_id", $treatment->business_id)
                ->where("is_specialist", true)
                ->whereIn("id", $request->input("specialistIds", []))
                ->pluck("id"));
    }

    /**
     * Copy the sent fields onto the treatment.
     */
    protected function fill(Treatment $treatment, Request $request): void
    {
        collect(self::FIELDS)
            ->filter(fn (string $column, string $input) => $request->has($input))
            ->each(fn (string $column, string $input) => $treatment->{$column} = match ($input) {
                "isAvailable" => $request->boolean($input),
                "price" => round((float) $request->input($input), 2),
                "durationMinutes", "specialistsRequired" => $request->integer($input),
                "description" => $request->input($input) ?: null,
                default => $request->input($input),
            });
    }

    /**
     * File the item under `treatmentCategoryId` (one of its business's categories
     * or subcategories), or else the top-level category named `category`
     * (made if it's new), at the end of it, unless it's already there.
     */
    protected function placeInCategory(Treatment $treatment, Request $request): void
    {
        $treatmentCategory = match (true) {
            $request->filled("treatmentCategoryId") => TreatmentCategory::query()
                ->where("business_id", $treatment->business_id)
                ->findOrFail($request->input("treatmentCategoryId")),
            $request->has("treatmentCategoryId") => null,
            default => $this->treatmentCategoryService->resolve(
                Business::query()
                    ->findOrFail($treatment->business_id),
                $request->input("category")
            ),
        };

        if ($treatment->exists && $treatment->treatment_category_id === $treatmentCategory?->id) {
            return;
        }

        $treatment->treatment_category_id = $treatmentCategory?->id;
        $treatment->position = Treatment::query()
            ->where("business_id", $treatment->business_id)
            ->where("treatment_category_id", $treatmentCategory?->id)
            ->max("position") + 1;
    }

    /**
     * Claim a newly uploaded photo, use one picked from Unsplash, or drop
     * the photo when `removeImage` is sent; either way the old file goes.
     */
    protected function attachImage(Treatment $treatment, Request $request): void
    {
        $suggested = $request->filled("suggestedPhotoId")
            ? $this->treatmentPhotoService->use($request->input("suggestedPhotoId"))
            : null;

        abort_if(
            $request->filled("suggestedPhotoId") && ! $suggested,
            422,
            "That photo couldn't be used. Please pick another or upload your own."
        );

        $path = ! $suggested && $request->filled("imageUploadId")
            ? collect($this->temporaryUploadService->claim(
                [$request->input("imageUploadId")],
                $request->user(),
                "treatments"
            ))->first()
            : null;

        if (! $suggested && ! $path && ! $request->boolean("removeImage")) {
            return;
        }

        if ($treatment->hasStoredImage()) {
            Storage::disk("public")->delete($treatment->image);
        }

        $treatment->image = $suggested["url"] ?? $path;
        $treatment->image_credit = $suggested["credit"] ?? null;
    }

    /**
     * A copy of the photo for a duplicate: its own file for an upload, the
     * same link for an Unsplash photo.
     */
    protected function copyImage(Treatment $treatment): ?string
    {
        $image = $treatment->image;

        if (! $treatment->hasStoredImage()) {
            return $image;
        }

        if (! Storage::disk("public")->exists($image)) {
            return null;
        }

        $copy = "treatments/" . Str::uuid() . "." . pathinfo($image, PATHINFO_EXTENSION);

        Storage::disk("public")->copy($image, $copy);

        return $copy;
    }
}
