<?php

namespace App\Http\Controllers;

use App\Http\Requests\Bookings\AvailabilityRequest;
use App\Http\Requests\Bookings\StoreBookingRequest;
use App\Http\Services\BookingService;
use App\Models\Booking;
use App\Models\BookingTreatment;
use App\Models\Business;
use App\Models\Treatment;
use App\Models\User;
use App\Models\UserBusiness;
use App\Services\AvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * What customers see without an account: every business, a business's treatments
 * and specialists, its free times, and following a booking by its id.
 * Booking and cancelling need an account.
 */
class PublicBusinessController extends Controller
{
    public function __construct(
        protected BookingService $service,
        protected AvailabilityService $availability,
    ) {
        //
    }

    /**
     * Every business, open ones (by their switch and hours) first, filtered by
     * `search` (name or location), with how many treatments each has
     * available.
     */
    public function index(Request $request): Response
    {
        $businesses = Business::query()
            ->withCount(["treatments as available_treatments_count" => fn (Builder $query) => $query->available()])
            ->when(
                $request->filled("search"),
                fn (Builder $query) => $query->where(fn (Builder $query) => $query
                    ->where("name", "LIKE", "%" . $request->input("search") . "%")
                    ->orWhere("location", "LIKE", "%" . $request->input("search") . "%"))
            )
            ->orderBy("name")
            ->limit(200)
            ->get()
            ->sortByDesc(fn (Business $business) => $business->isOpenNow())
            ->values()
            ->map(fn (Business $business) => [
                "id" => $business->id,
                "name" => $business->name,
                "location" => $business->location,
                "description" => $business->description,
                "homeVisitFee" => (float) $business->home_visit_fee,
                "offersOnSite" => $business->offers_on_site,
                "offersHomeVisits" => $business->offers_home_visits,
                "isOpen" => $business->isOpenNow(),
                "isTakingBookings" => $business->is_open,
                "opensAt" => $business->opensAt()?->toIso8601String(),
                "treatmentsCount" => (int) $business->available_treatments_count,
            ]);

        return response(["data" => $businesses], 200);
    }

    /**
     * The business, what's available on its menu by category, and its specialists
     * when customers pick their own. Linked by id (or slug).
     */
    public function show(string $business): Response
    {
        $business = Business::findForCustomers($business);

        // The owner's order: categories as arranged (switched-off ones
        // left out), a category's own treatments before its subcategories,
        // then the treatments without a category.
        $treatments = $business
            ->treatments()
            ->available()
            ->with(["treatmentCategory.parent:id,name,position", "specialists:id"])
            ->get()
            ->sortBy(fn (Treatment $treatment) => [
                ($treatment->treatmentCategory?->parent ?? $treatment->treatmentCategory)?->position ?? PHP_INT_MAX,
                $treatment->treatmentCategory?->parent ? $treatment->treatmentCategory->position : -1,
                $treatment->position,
            ])
            ->values()
            ->map(fn (Treatment $treatment) => [
                "id" => $treatment->id,
                "name" => $treatment->name,
                "category" => ($treatment->treatmentCategory?->parent ?? $treatment->treatmentCategory)?->name,
                "subcategory" => $treatment->treatmentCategory?->parent ? $treatment->treatmentCategory->name : null,
                "description" => $treatment->description,
                "image" => $treatment->imageUrl(),
                "imageCredit" => $treatment->image_credit,
                "price" => (float) $treatment->price,
                "durationMinutes" => $treatment->duration_minutes,
                // How many specialists it takes at once; customers pick up to that many.
                "specialistsRequired" => $treatment->specialists_required,
                // Who customers pick from; empty when any specialist does it.
                "specialistIds" => $treatment->specialists->modelKeys(),
            ]);

        return response([
            "data" => [
                "id" => $business->id,
                "name" => $business->name,
                "location" => $business->location,
                "phone" => $business->phone,
                "description" => $business->description,
                "homeVisitFee" => (float) $business->home_visit_fee,
                "offersOnSite" => $business->offers_on_site,
                "offersHomeVisits" => $business->offers_home_visits,
                "specialistSelection" => $business->specialist_selection,
                "cancellationPolicy" => $business->cancellation_policy,
                "cancellationNoticeHours" => $business->cancellation_notice_hours,
                // The platform's, on every booking: flat or a percentage of
                // the treatments, shown above the total.
                "serviceFee" => Booking::serviceFeeRule(),
                "isOpen" => $business->isOpenNow(),
                "isTakingBookings" => $business->is_open,
                "opensAt" => $business->opensAt()?->toIso8601String(),
                "openingHours" => $business->opening_hours,
                "bookableDays" => Booking::BOOKABLE_DAYS,
                "treatments" => $treatments,
                "specialists" => $business->customerPicksSpecialist()
                    ? $business
                        ->specialists()
                        ->with("user:id,name,avatar")
                        ->get()
                        ->sortBy("user.name")
                        ->values()
                        ->map(fn (UserBusiness $specialist) => [
                            "id" => $specialist->id,
                            "name" => $specialist->user->name,
                            "avatar" => $specialist->user->avatar,
                        ])
                    : [],
            ],
        ], 200);
    }

    /**
     * The free start times on a day for the chosen treatments, where, and
     * (when customers pick) with whom for each.
     */
    public function availability(AvailabilityRequest $request, string $business): Response
    {
        $slots = $this->availability
            ->slots($request->business(), $request->treatments(), CarbonImmutable::parse($request->input("date")), $request->input("visitType"), $request->picks())
            ->map(fn (CarbonImmutable $startsAt) => [
                "startsAt" => $startsAt->toIso8601String(),
                "time" => $startsAt->format("H:i"),
            ]);

        return response([
            "data" => [
                "date" => $request->input("date"),
                "durationMinutes" => $this->availability->durationOf($request->treatments()),
                "slots" => $slots,
            ],
        ], 200);
    }

    /**
     * Book a signed-in customer in. The response carries the booking's id,
     * which is the customer's link to follow it; it's in their customer
     * portal too.
     */
    public function storeBooking(StoreBookingRequest $request, string $business): Response
    {
        $booking = $this->service->place($request->business(), $request->validated(), $request->user(), $request->picks());

        return response([
            "status" => true,
            "message" => "Booking " . $booking->reference() . " Made",
            "data" => $this->bookingData($booking),
        ], 201);
    }

    /**
     * A booking's progress, for the customer's tracking page.
     */
    public function showBooking(string $id): Response
    {
        $booking = Booking::query()
            ->with(["bookingTreatments.specialists:id,name,avatar", "specialists:id,name,avatar", "business"])
            ->findOrFail($id);

        return response(["data" => $this->bookingData($booking)], 200);
    }

    /**
     * The customer who made the booking cancels it, up to the business's notice
     * period. Later than that, they're pointed to the business.
     */
    public function cancelBooking(Request $request, string $id): Response
    {
        $booking = Booking::query()
            ->with("business")
            ->placedBy($request->user())
            ->findOrFail($id);

        if (! $booking->cancellableByCustomer()) {
            throw ValidationException::withMessages(["status" => in_array($booking->status, Booking::OPEN_STATUSES, true) ? "It's too close to your booking to cancel here. Call " . $booking->business->name . " on " . $booking->business->phone . "." : "This booking can't be cancelled."]);
        }

        [$saved, $message, $booking] = $this->service->cancelByCustomer($booking, $request->user());

        return response([
            "status" => $saved,
            "message" => $message,
            "data" => $this->bookingData($booking->load(["bookingTreatments.specialists:id,name,avatar", "specialists:id,name,avatar"])),
        ], 200);
    }

    /**
     * What the customer sees of their booking: never the business's other
     * bookings, and their own contact details only as they gave them.
     *
     * @return array<string, mixed>
     */
    protected function bookingData(Booking $booking): array
    {
        $booking->loadMissing(Booking::STEP_USERS);

        return [
            "id" => $booking->id,
            "reference" => $booking->reference(),
            "status" => $booking->status,
            "customerName" => $booking->customer_name,
            "visitType" => $booking->visit_type,
            "address" => $booking->address,
            "notes" => $booking->notes,
            "startsAt" => $booking->starts_at->toIso8601String(),
            "endsAt" => $booking->ends_at->toIso8601String(),
            "paymentMethod" => $booking->payment_method,
            "isPaid" => (bool) $booking->paid_at,
            "subtotal" => (float) $booking->subtotal,
            "homeVisitFee" => (float) $booking->home_visit_fee,
            "serviceFee" => (float) $booking->service_fee,
            "total" => (float) $booking->total,
            "treatments" => $booking
                ->bookingTreatments
                ->map(fn (BookingTreatment $treatment) => [
                    "name" => $treatment->name,
                    "price" => (float) $treatment->price,
                    "durationMinutes" => $treatment->duration_minutes,
                    "startsAt" => $treatment->starts_at?->toIso8601String(),
                    "specialists" => $this->firstNames($treatment->specialists),
                ])
                ->values(),
            "specialists" => $this->firstNames($booking->specialists),
            "canCancel" => $booking->cancellableByCustomer(),
            "cancelledByCustomer" => $booking->cancelled_by !== null && $booking->cancelled_by === $booking->user_id,
            "cancellableUntil" => $booking->cancellableUntil()->toIso8601String(),
            "steps" => $this->steps($booking),
            "business" => [
                "id" => $booking->business->id,
                "name" => $booking->business->name,
                "phone" => $booking->business->phone,
                "location" => $booking->business->location,
                "cancellationPolicy" => $booking->business->cancellation_policy,
            ],
            "createdAt" => $booking->created_at?->toDateTimeString(),
            "updatedAt" => $booking->updated_at?->toDateTimeString(),
        ];
    }

    /**
     * When each status was reached and who moved the booking there, keyed
     * by status. Anyone with the tracking link sees this, so staff show by
     * first name only.
     *
     * @return array<string, array{at: ?string, by: ?string}>
     */
    protected function steps(Booking $booking): array
    {
        return collect([
            Booking::PENDING => [$booking->created_at, $booking->customer_name],
            Booking::CONFIRMED => [$booking->confirmed_at, $booking->confirmedBy?->name],
            Booking::IN_PROGRESS => [$booking->started_at, $booking->startedBy?->name],
            Booking::COMPLETED => [$booking->completed_at, $booking->completedBy?->name],
            Booking::CANCELLED => [$booking->cancelled_at, $booking->cancelledBy?->name],
            Booking::NO_SHOW => [$booking->no_show_at, $booking->noShowBy?->name],
        ])
            ->filter(fn (array $step) => $step[0] !== null)
            ->map(fn (array $step, string $status) => [
                "at" => $step[0]->toDateTimeString(),
                "by" => $status === Booking::PENDING || $step[1] === null
                    ? $step[1]
                    : str($step[1])->before(" ")->toString(),
            ])
            ->all();
    }

    /**
     * Specialists by first name, with their photos: anyone with the tracking
     * link sees these.
     *
     * @param  iterable<int, User>  $specialists
     * @return Collection<int, array{name: string, avatar: ?string}>
     */
    protected function firstNames(iterable $specialists): Collection
    {
        return collect($specialists)
            ->map(fn (User $specialist) => [
                "name" => str($specialist->name)
                    ->before(" ")
                    ->toString(),
                "avatar" => $specialist->avatar,
            ])
            ->values();
    }
}
