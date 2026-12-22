<?php

namespace App\Http\Controllers;

use App\Http\Services\CustomerService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/**
 * The customer portal: every signed-in user can follow the bookings they
 * placed while signed in.
 */
class CustomerController extends Controller
{
    public function __construct(protected CustomerService $service)
    {
        //
    }

    public function dashboard(Request $request): Response
    {
        return response([
            "data" => $this->service->dashboard($request->user()),
        ], 200);
    }

    public function bookings(Request $request): AnonymousResourceCollection
    {
        return $this->service->bookings($request);
    }
}
