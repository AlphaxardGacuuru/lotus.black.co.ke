<?php

namespace App\Http\Services;

use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * The customer portal: the bookings a user placed while signed in.
 */
class CustomerService extends Service
{
    /**
     * How many bookings the customer has made, how many are still coming
     * up, what they've spent (on completed bookings) and their latest
     * bookings.
     *
     * @return array<string, mixed>
     */
    public function dashboard(User $user): array
    {
        $bookings = fn (): Builder => Booking::query()
            ->placedBy($user);

        return [
            "bookingsCount" => $bookings()
                ->count(),
            "openBookingsCount" => $bookings()
                ->open()
                ->count(),
            "totalSpent" => (float) $bookings()
                ->where("status", Booking::COMPLETED)
                ->sum("total"),
            "recentBookings" => BookingResource::collection($bookings()
                ->with(["bookingTreatments.specialists:id,name,avatar", "specialists:id,name,avatar", "business:id,name"])
                ->orderByDesc("starts_at")
                ->limit(5)
                ->get()),
        ];
    }

    /**
     * The customer's bookings, filtered by `status` ("open" for everything
     * still coming up, soonest first, or a comma separated list, latest
     * first).
     */
    public function bookings(Request $request): AnonymousResourceCollection
    {
        $statuses = str($request->input("status"))
            ->explode(",")
            ->filter();

        $bookings = Booking::query()
            ->placedBy($request->user())
            ->with(["bookingTreatments.specialists:id,name,avatar", "specialists:id,name,avatar", "business:id,name"])
            ->when(
                $statuses->contains("open"),
                fn (Builder $query) => $query
                    ->open()
                    ->orderBy("starts_at"),
                fn (Builder $query) => $query
                    ->when(
                        $statuses->isNotEmpty(),
                        fn (Builder $query) => $query->whereIn("status", $statuses)
                    )
                    ->orderByDesc("starts_at")
            )
            ->paginate(min(max($request->integer("perPage", 20), 1), 100))
            ->withQueryString();

        return BookingResource::collection($bookings);
    }
}
