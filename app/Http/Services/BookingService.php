<?php

namespace App\Http\Services;

use App\Events\BookingCreatedEvent;
use App\Events\BookingStatusUpdatedEvent;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\Business;
use App\Models\Treatment;
use App\Models\User;
use App\Services\AvailabilityService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingService extends Service
{
    public function __construct(protected AvailabilityService $availability)
    {
        parent::__construct();
    }

    /**
     * Bookings on the businesses the user manages, filtered by `businessId`,
     * `status` ("open" for everything still to do, or a comma separated
     * list), `search` (customer, phone, address or number), `date` (Y-m-d,
     * when it starts), `specialistId` (a user's id) and `completedOn`
     * (Y-m-d). Soonest first for a day, newest first otherwise. Each
     * booking comes with its specialists and who handled each step.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $statuses = str($request->input("status"))
            ->explode(",")
            ->filter();

        $bookings = Booking::query()
            ->accessibleBy($request->user())
            ->with(["bookingTreatments.specialists:id,name,avatar", "specialists:id,name,avatar", "business:id,name", ...Booking::STEP_USERS])
            ->when(
                $request->filled("businessId") && $request->input("businessId") !== "All",
                fn (Builder $query) => $query->where("business_id", $request->input("businessId"))
            )
            ->when(
                $statuses->contains("open"),
                fn (Builder $query) => $query->open(),
                fn (Builder $query) => $query->when(
                    $statuses->isNotEmpty(),
                    fn (Builder $query) => $query->whereIn("status", $statuses)
                )
            )
            ->when(
                $request->filled("search"),
                fn (Builder $query) => $query->where(fn (Builder $query) => $query
                    ->where("customer_name", "LIKE", "%" . $request->input("search") . "%")
                    ->orWhere("customer_phone", "LIKE", "%" . $request->input("search") . "%")
                    ->orWhere("address", "LIKE", "%" . $request->input("search") . "%")
                    ->orWhere("number", ltrim((string) $request->input("search"), "#0")))
            )
            ->when(
                $request->filled("specialistId"),
                fn (Builder $query) => $query->whereHas("specialists", fn (Builder $query) => $query
                    ->where("users.id", $request->input("specialistId")))
            )
            ->when(
                $request->filled("date"),
                fn (Builder $query) => $query
                    ->whereDate("starts_at", $request->date("date"))
                    ->orderBy("starts_at"),
                fn (Builder $query) => $query->orderByDesc("starts_at")
            )
            ->when(
                $request->filled("completedOn"),
                fn (Builder $query) => $query->completedOn($request->date("completedOn"))
            )
            ->paginate(min(max($request->integer("perPage", 20), 1), 200))
            ->withQueryString();

        return BookingResource::collection($bookings);
    }

    /**
     * Move the booking to the next status (the request has checked the
     * move is allowed), stamp the step with when and by whom, and tell the
     * customer and the business's screens. Completed bookings paid in cash or
     * M-Pesa count as paid unless the business already marked them.
     *
     * @return array{0: bool, 1: string, 2: Booking}
     */
    public function updateStatus(Booking $booking, string $status, User $user): array
    {
        $booking->status = $status;
        $booking->stampStep($status, $user);

        if ($status === Booking::COMPLETED && ! $booking->paid_at) {
            $booking->paid_at = now();
            $booking->paid_by = $user->id;
        }

        $saved = $booking->save();

        BookingStatusUpdatedEvent::dispatch($booking);

        $message = str($status)
            ->replace("_", " ")
            ->ucfirst()
            ->prepend("Booking ", $booking->reference(), ": ")
            ->toString();

        return [$saved, $message, $booking];
    }

    /**
     * Mark the booking paid (or not paid, to undo a mistake) and note who
     * did. Only the last person to mark it paid is kept.
     *
     * @return array{0: bool, 1: string, 2: Booking}
     */
    public function updatePayment(Booking $booking, bool $paid, User $user, ?string $paymentMethod = null): array
    {
        $booking->paid_at = $paid ? ($booking->paid_at ?? now()) : null;
        $booking->paid_by = $paid ? $user->id : null;
        $booking->payment_method = $paymentMethod ?? $booking->payment_method;

        $saved = $booking->save();

        $message = "Booking " . $booking->reference() . ($paid ? " Marked Paid" : " Marked Not Paid");

        return [$saved, $message, $booking];
    }

    /**
     * Book a customer in: copy each treatment's name, price and duration,
     * add the home visit fee (home visits only) and the platform's service
     * fee, and number it after the business's last booking. The treatments
     * run one after another in the order chosen, each with as many
     * specialists as it takes: the ones picked for it (treatment id => user
     * business ids), then whoever's free.
     * The request has checked the business takes bookings, every treatment is
     * on its menu and available, and each pick does their treatment.
     *
     * The business is locked while the time is checked, so two customers can't
     * book the same specialist at once: the second is told the time's gone.
     *
     * @param  array{customerPhone?: ?string, visitType: string, address?: string, notes?: ?string, paymentMethod: string, startsAt: string, treatmentIds: array<int, string>}  $data
     * @param  array<string, array<int, string>>  $picks
     *
     * @throws ValidationException when the time is no longer free.
     */
    public function place(Business $business, array $data, User $customer, array $picks = []): Booking
    {
        $booking = DB::transaction(function() use ($business, $data, $customer, $picks): Booking {
            Business::query()
                ->whereKey($business->id)
                ->lockForUpdate()
                ->first();

            $treatments = Treatment::query()
                ->with(["treatmentCategory:id,parent_id,name", "specialists:id"])
                ->where("business_id", $business->id)
                ->whereIn("id", $data["treatmentIds"])
                ->get()
                ->sortBy(fn (Treatment $treatment) => array_search($treatment->id, $data["treatmentIds"], true))
                ->values();

            $startsAt = CarbonImmutable::parse($data["startsAt"])
                ->setTimezone(config("app.timezone"));

            $plan = $this->availability->assign($business, $treatments, $startsAt, $data["visitType"], $picks);

            if (! $plan) {
                throw ValidationException::withMessages(["startsAt" => $picks ? "The specialists you picked are no longer free then. Pick another time." : "That time is no longer free. Pick another time."]);
            }

            $lastNumber = Booking::query()
                ->where("business_id", $business->id)
                ->max("number");

            $booking = new Booking;
            $booking->business_id = $business->id;
            $booking->user_id = $customer->id;
            $booking->number = ($lastNumber ?? 0) + 1;
            $booking->customer_name = $customer->name;
            $booking->customer_phone = ($data["customerPhone"] ?? null) ?: $customer->phone;
            $booking->customer_email = $customer->email;
            $booking->visit_type = $data["visitType"];
            $booking->address = $booking->isHomeVisit() ? $data["address"] : null;
            $booking->notes = $data["notes"] ?? null;
            $booking->payment_method = $data["paymentMethod"];
            $booking->status = Booking::PENDING;
            $booking->starts_at = $startsAt;
            $booking->ends_at = $startsAt->addMinutes($this->availability->durationOf($treatments));
            $booking->subtotal = round($treatments->sum("price"), 2);
            $booking->home_visit_fee = $booking->isHomeVisit() ? (float) $business->home_visit_fee : 0;
            $booking->service_fee = Booking::serviceFeeFor($booking->subtotal);
            $booking->total = round($booking->subtotal + $booking->home_visit_fee + $booking->service_fee, 2);
            // Booked under the terms the customer agreed to on sign up (or
            // just now, on an account that never had).
            $booking->terms_accepted_at = now();
            $booking->save();

            $plan->each(fn (array $planned) => $booking
                ->bookingTreatments()
                ->create([
                    "treatment_id" => $planned["treatment"]->id,
                    "name" => $planned["treatment"]->bookingName(),
                    "price" => (float) $planned["treatment"]->price,
                    "duration_minutes" => $planned["treatment"]->duration_minutes,
                    "specialists_required" => $planned["treatment"]->specialists_required,
                    "starts_at" => $planned["startsAt"],
                    "ends_at" => $planned["endsAt"],
                ])
                ->specialists()
                ->attach($planned["specialists"]->pluck("user_id")));

            $booking
                ->specialists()
                ->attach($plan
                    ->flatMap(fn (array $planned) => $planned["specialists"]->pluck("user_id"))
                    ->unique()
                    ->values());

            // Asked for when booking because the profile had none: keep them
            // there so they aren't asked again.
            $customer
                ->forceFill(array_filter([
                    "phone" => $customer->phone ?: $booking->customer_phone,
                    "address" => $booking->address ?: $customer->address,
                    "terms_accepted_at" => $customer->terms_accepted_at ?? now(),
                ]))
                ->save();

            return $booking;
        });

        BookingCreatedEvent::dispatch($booking);

        return $booking->load(["bookingTreatments.specialists:id,name,avatar", "specialists:id,name,avatar", "business"]);
    }

    /**
     * The customer cancels their own booking, which they can until the
     * business's notice period (the request has checked).
     *
     * @return array{0: bool, 1: string, 2: Booking}
     */
    public function cancelByCustomer(Booking $booking, User $customer): array
    {
        $booking->status = Booking::CANCELLED;
        $booking->stampStep(Booking::CANCELLED, $customer);

        $saved = $booking->save();

        BookingStatusUpdatedEvent::dispatch($booking);

        return [$saved, "Booking " . $booking->reference() . " Cancelled", $booking];
    }
}
