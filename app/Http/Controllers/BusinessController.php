<?php

namespace App\Http\Controllers;

use App\Http\Requests\Businesses\StoreBusinessRequest;
use App\Http\Requests\Businesses\UpdateBusinessRequest;
use App\Http\Resources\BusinessResource;
use App\Http\Services\BusinessService;
use App\Models\Business;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class BusinessController extends Controller
{
    public function __construct(protected BusinessService $service)
    {
        //
    }

    /**
     * The businesses the user owns or is staff on.
     */
    public function index(Request $request): Response|AnonymousResourceCollection
    {
        return $this->service->index($request);
    }

    /**
     * Add a business for the current user.
     */
    public function store(StoreBusinessRequest $request): Response
    {
        [$saved, $message, $business] = $this->service->store($request);

        return response([
            "status" => $saved,
            "message" => $message,
            "data" => new BusinessResource($business),
        ], 201);
    }

    /**
     * One business the user owns or is staff on.
     */
    public function show(string $id): BusinessResource
    {
        $business = Business::query()
            ->findOrFail($id);

        Gate::authorize("view", $business);

        return $this->service->show($business);
    }

    /**
     * Update the fields that were sent.
     */
    public function update(UpdateBusinessRequest $request, string $id): Response
    {
        [$saved, $message, $business] = $this->service->update($request, $request->business());

        return response([
            "status" => $saved,
            "message" => $message,
            "data" => new BusinessResource($business),
        ], 200);
    }

    /**
     * Delete a business the user owns.
     */
    public function destroy(string $id): Response
    {
        $business = Business::query()
            ->findOrFail($id);

        Gate::authorize("delete", $business);

        [$deleted, $message, $business] = $this->service->destroy($business);

        return response([
            "status" => $deleted,
            "message" => $message,
            "data" => ["id" => $business->id],
        ], 200);
    }
}
