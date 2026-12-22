<?php

namespace App\Http\Controllers;

use App\Http\Requests\Treatments\StoreTreatmentRequest;
use App\Http\Requests\Treatments\UpdateTreatmentRequest;
use App\Http\Resources\TreatmentResource;
use App\Http\Services\TreatmentService;
use App\Models\Business;
use App\Models\Treatment;
use App\Models\TreatmentCategory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class TreatmentController extends Controller
{
    public function __construct(protected TreatmentService $service)
    {
        //
    }

    /**
     * Menu items on the businesses the user manages.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        return $this->service->index($request);
    }

    public function store(StoreTreatmentRequest $request): Response
    {
        [$saved, $message, $treatment] = $this->service->store($request, $request->business());

        return response([
            "status" => $saved,
            "message" => $message,
            "data" => new TreatmentResource($treatment),
        ], 201);
    }

    public function show(string $id): TreatmentResource
    {
        $treatment = Treatment::query()
            ->with(["business:id,name,user_id", "treatmentCategory:id,name"])
            ->findOrFail($id);

        Gate::authorize("view", $treatment);

        return new TreatmentResource($treatment);
    }

    /**
     * Update the fields that were sent (the availability toggle sends only
     * `isAvailable`).
     */
    public function update(UpdateTreatmentRequest $request, string $id): Response
    {
        [$saved, $message, $treatment] = $this->service->update($request, $request->treatment());

        return response([
            "status" => $saved,
            "message" => $message,
            "data" => new TreatmentResource($treatment),
        ], 200);
    }

    /**
     * A copy of the item, straight after it on the menu.
     */
    public function duplicate(string $id): Response
    {
        $treatment = Treatment::query()
            ->findOrFail($id);

        Gate::authorize("update", $treatment);

        [$saved, $message, $copy] = $this->service->duplicate($treatment);

        return response([
            "status" => $saved,
            "message" => $message,
            "data" => new TreatmentResource($copy),
        ], 201);
    }

    /**
     * Put the items in `ids` in that booking under `treatmentCategoryId` (none
     * when it's null), which is where a drag dropped them.
     */
    public function reorder(Request $request): Response
    {
        $request->validate([
            "businessId" => ["required", "uuid"],
            "treatmentCategoryId" => ["present", "nullable", "uuid"],
            "ids" => ["required", "array", "max:500"],
            "ids.*" => ["uuid"],
        ]);

        $business = Business::query()
            ->findOrFail($request->input("businessId"));

        Gate::authorize("update", $business);

        $treatmentCategory = $request->filled("treatmentCategoryId")
            ? TreatmentCategory::query()
                ->where("business_id", $business->id)
                ->findOrFail($request->input("treatmentCategoryId"))
            : null;

        $this->service->reorder($business, $treatmentCategory, $request->input("ids"));

        return response([
            "status" => true,
            "message" => "Menu Reordered",
        ], 200);
    }

    public function destroy(string $id): Response
    {
        $treatment = Treatment::query()
            ->findOrFail($id);

        Gate::authorize("delete", $treatment);

        [$deleted, $message, $treatment] = $this->service->destroy($treatment);

        return response([
            "status" => $deleted,
            "message" => $message,
            "data" => ["id" => $treatment->id],
        ], 200);
    }
}
