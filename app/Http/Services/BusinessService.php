<?php

namespace App\Http\Services;

use App\Http\Resources\BusinessResource;
use App\Models\Booking;
use App\Models\Business;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class BusinessService extends Service
{
    /**
     * Fields the forms send, keyed by request name, with their columns.
     *
     * @var array<string, string>
     */
    protected const FIELDS = [
        "name" => "name",
        "location" => "location",
        "phone" => "phone",
        "description" => "description",
        "offersOnSite" => "offers_on_site",
        "offersHomeVisits" => "offers_home_visits",
        "homeVisitFee" => "home_visit_fee",
        "homeVisitTravelMinutes" => "home_visit_travel_minutes",
        "specialistSelection" => "specialist_selection",
        "cancellationPolicy" => "cancellation_policy",
        "cancellationNoticeHours" => "cancellation_notice_hours",
        "isOpen" => "is_open",
        "openingHours" => "opening_hours",
    ];

    /**
     * The businesses the user owns or is staff on (every business for the
     * Super Admin), optionally narrowed by `businessId`, `name` and sorted.
     * `idAndName` returns a plain id/name list for pickers.
     */
    public function index(Request $request): Response|AnonymousResourceCollection
    {
        $businessQuery = Business::query()
            ->accessibleBy($request->user())
            ->tap(fn (Builder $query) => $this->search($query, $request));

        if ($request->filled("idAndName")) {
            return response([
                "data" => $businessQuery
                    ->select(["id", "name", "slug"])
                    ->orderBy("name")
                    ->get(),
            ], 200);
        }

        [$sortColumn, $sortDirection] = $this->sort($request);

        $businesses = $businessQuery
            ->with("user:id,name")
            ->withCount([
                "treatments",
                "bookings as open_bookings_count" => fn (Builder $query) => $query->open(),
            ])
            ->orderBy($sortColumn, $sortDirection)
            ->paginate(min(max($request->integer("perPage", 15), 1), 100))
            ->withQueryString();

        return BusinessResource::collection($businesses);
    }

    /**
     * One business with its treatment and open booking counts.
     */
    public function show(Business $business): BusinessResource
    {
        $business->loadCount([
            "treatments",
            "bookings as open_bookings_count" => fn (Builder $query) => $query->open(),
        ]);

        return new BusinessResource($business);
    }

    /**
     * Store a business for the current user.
     *
     * @return array{0: bool, 1: string, 2: Business}
     */
    public function store(Request $request): array
    {
        $business = new Business;
        $business->user_id = $request->user()->id;
        $this->fill($business, $request);

        $saved = $business->save();

        return [$saved, $business->name . " Created Successfully", $business];
    }

    /**
     * Update the fields that were sent. A new name gives the business a new
     * link.
     *
     * @return array{0: bool, 1: string, 2: Business}
     */
    public function update(Request $request, Business $business): array
    {
        $this->fill($business, $request);

        if ($business->isDirty("name")) {
            $business->slug = Business::uniqueSlug($business->name, $business->id);
        }

        $saved = $business->save();

        return [$saved, $business->name . " Updated Successfully", $business];
    }

    /**
     * @return array{0: bool, 1: string, 2: Business}
     */
    public function destroy(Business $business): array
    {
        $deleted = (bool) $business->delete();

        return [$deleted, $business->name . " Deleted Successfully", $business];
    }

    /**
     * Filters from the query string. `businessId` can only narrow the list
     * (the access scope is applied first); "All" means no narrowing.
     *
     * @param  Builder<Business>  $query
     * @return Builder<Business>
     */
    public function search(Builder $query, Request $request): Builder
    {
        $businessIds = str($request->input("businessId"))
            ->explode(",")
            ->filter();

        return $query
            ->when(
                $businessIds->isNotEmpty() && ! $businessIds->contains("All"),
                fn (Builder $query) => $query->whereIn("id", $businessIds)
            )
            ->when(
                $request->filled("name"),
                fn (Builder $query) => $query->where("name", "LIKE", "%" . $request->input("name") . "%")
            );
    }

    /**
     * Copy the sent fields onto the business.
     */
    protected function fill(Business $business, Request $request): void
    {
        collect(self::FIELDS)
            ->filter(fn (string $column, string $input) => $request->has($input))
            ->each(fn (string $column, string $input) => $business->{$column} = match ($input) {
                "isOpen", "offersOnSite", "offersHomeVisits" => $request->boolean($input),
                "homeVisitTravelMinutes", "cancellationNoticeHours" => $request->integer($input),
                "openingHours" => self::hoursFrom($request, $input),
                "homeVisitFee" => round((float) $request->input($input), 2),
                "description", "cancellationPolicy" => $request->input($input) ?: null,
                default => $request->input($input),
            });
    }

    /**
     * Each day's hours as sent (null for a day off), or null for no set
     * hours. Shared with specialists' working hours.
     *
     * @return array<string, array{open: string, close: string}|null>|null
     */
    public static function hoursFrom(Request $request, string $input): ?array
    {
        return $request->input($input)
            ? collect(Business::DAYS)
                ->mapWithKeys(fn (string $day) => [$day => $request->input("{$input}.{$day}")
                    ? collect($request->input("{$input}.{$day}"))->only(["open", "close"])->all()
                    : null])
                ->all()
            : null;
    }

    /**
     * Resolve the sort column/direction from the request, falling back to
     * the default "created_at desc" when no valid sort is requested.
     *
     * @return array{0: string, 1: string}
     */
    protected function sort(Request $request): array
    {
        $sortColumn = collect([
            "name" => "name",
            "location" => "location",
            "homeVisitFee" => "home_visit_fee",
        ])->get($request->query("sort"));

        if (! $sortColumn) {
            return ["created_at", "desc"];
        }

        return [$sortColumn, $request->query("direction") === "asc" ? "asc" : "desc"];
    }
}
