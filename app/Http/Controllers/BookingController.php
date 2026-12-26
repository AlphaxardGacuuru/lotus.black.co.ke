<?php

namespace App\Http\Controllers;

use App\Http\Requests\Bookings\UpdateBookingRequest;
use App\Http\Resources\BookingResource;
use App\Http\Services\BookingService;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

/**
 * The business's side of bookings: the day's calendar and the list, and moving
 * bookings along. Customers book through PublicBusinessController.
 */
class BookingController extends Controller
{
    public function __construct(protected BookingService $service)
    {
        //
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            "date" => ["nullable", "date_format:Y-m-d"],
            "completedOn" => ["nullable", "date_format:Y-m-d"],
            "specialistId" => ["nullable", "uuid"],
        ]);

        return $this->service->index($request);
    }

    public function show(string $id): BookingResource
    {
        $booking = Booking::query()
            ->with(["bookingTreatments.specialists:id,name,avatar", "specialists:id,name,avatar", "business", ...Booking::STEP_USERS])
            ->findOrFail($id);

        Gate::authorize("view", $booking);

        return new BookingResource($booking);
    }

    /**
     * Move the booking to its next status, or mark it paid or not paid.
     */
    public function update(UpdateBookingRequest $request, string $id): Response
    {
        $booking = $request->booking();

        [$saved, $message, $booking] = $request->filled("status")
            ? $this->service->updateStatus($booking, $request->input("status"), $request->user())
            : $this->service->updatePayment($booking, $request->boolean("paid"), $request->user(), $request->input("paymentMethod"));

        return response([
            "status" => $saved,
            "message" => $message,
            "data" => new BookingResource($booking->load(["bookingTreatments.specialists:id,name,avatar", "specialists:id,name,avatar", ...Booking::STEP_USERS])),
        ], 200);
    }
}
