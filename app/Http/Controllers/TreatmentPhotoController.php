<?php

namespace App\Http\Controllers;

use App\Http\Services\TreatmentPhotoService;
use App\Models\Business;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Suggested photos for a service, for the people who run a business.
 */
class TreatmentPhotoController extends Controller
{
    public function __construct(protected TreatmentPhotoService $service)
    {
        //
    }

    /**
     * Photos that match the service, found by the AI's searches.
     */
    public function suggest(Request $request): Response
    {
        $this->ensureRunsABusiness($request);

        $request->validate([
            "name" => ["required", "string", "max:255"],
            "category" => ["nullable", "string", "max:100"],
            "subcategory" => ["nullable", "string", "max:100"],
            "description" => ["nullable", "string", "max:1000"],
        ]);

        return response([
            "data" => $this->service->suggest(
                $request->input("name"),
                $request->input("category"),
                $request->input("subcategory"),
                $request->input("description"),
            ),
        ], 200);
    }

    protected function ensureRunsABusiness(Request $request): void
    {
        abort_unless(Business::query()
            ->accessibleBy($request->user())
            ->exists(), 403, "Only businesses can look for service photos.");
    }
}
