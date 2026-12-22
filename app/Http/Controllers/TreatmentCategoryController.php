<?php

namespace App\Http\Controllers;

use App\Http\Requests\TreatmentCategories\StoreTreatmentCategoryRequest;
use App\Http\Requests\TreatmentCategories\UpdateTreatmentCategoryRequest;
use App\Http\Resources\TreatmentCategoryResource;
use App\Http\Services\TreatmentCategoryService;
use App\Models\Business;
use App\Models\TreatmentCategory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class TreatmentCategoryController extends Controller
{
    public function __construct(protected TreatmentCategoryService $service)
    {
        //
    }

    /**
     * The business's whole menu: categories in order with their items and
     * subcategories, and the items without a category under `uncategorised`.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate(["businessId" => ["required", "uuid"]]);

        $business = Business::query()
            ->findOrFail($request->input("businessId"));

        Gate::authorize("view", $business);

        return $this->service->index($business);
    }

    public function store(StoreTreatmentCategoryRequest $request): Response
    {
        [$saved, $message, $treatmentCategory] = $this->service->store($request->business(), $request->input("name"), $request->parent());

        return response([
            "status" => $saved,
            "message" => $message,
            "data" => new TreatmentCategoryResource($treatmentCategory),
        ], 201);
    }

    public function update(UpdateTreatmentCategoryRequest $request, string $id): Response
    {
        [$saved, $message, $treatmentCategory] = $this->service->update($request, $request->treatmentCategory());

        return response([
            "status" => $saved,
            "message" => $message,
            "data" => new TreatmentCategoryResource($treatmentCategory),
        ], 200);
    }

    public function destroy(string $id): Response
    {
        $treatmentCategory = TreatmentCategory::query()
            ->findOrFail($id);

        Gate::authorize("delete", $treatmentCategory);

        [$deleted, $message, $treatmentCategory] = $this->service->destroy($treatmentCategory);

        return response([
            "status" => $deleted,
            "message" => $message,
            "data" => ["id" => $treatmentCategory->id],
        ], 200);
    }

    /**
     * Put the business's categories in the order of `ids`.
     */
    public function reorder(Request $request): Response
    {
        $request->validate([
            "businessId" => ["required", "uuid"],
            "ids" => ["required", "array", "max:200"],
            "ids.*" => ["uuid"],
        ]);

        $business = Business::query()
            ->findOrFail($request->input("businessId"));

        Gate::authorize("update", $business);

        $this->service->reorder($business, $request->input("ids"));

        return response([
            "status" => true,
            "message" => "Menu Reordered",
        ], 200);
    }
}
