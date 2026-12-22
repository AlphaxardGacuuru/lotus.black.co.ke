<?php

namespace App\Http\Controllers;

use App\Http\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class DashboardController extends Controller
{
    public function __construct(protected DashboardService $service)
    {
        //
    }

    /**
     * The business dashboard, for every business the user manages or one
     * (`businessId`).
     */
    public function index(Request $request): Response
    {
        return response([
            "data" => $this->service->index($request->user(), $request->input("businessId")),
        ], 200);
    }

    /**
     * The super admin's platform dashboard.
     */
    public function platform(): Response
    {
        return response([
            "data" => $this->service->platform(),
        ], 200);
    }
}
