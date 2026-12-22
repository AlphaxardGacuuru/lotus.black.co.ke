<?php

namespace App\Http\Services;

use App\Models\Booking;
use App\Models\BookingTreatment;
use App\Models\Business;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class DashboardService extends Service
{
    /**
     * Today's appointments and takings, the open bookings by status, the
     * last 7 days of takings and the most booked treatments of the last 30
     * days, across the businesses the user manages (or just `$businessId`). Days are
     * when appointments take place; cancelled ones and no-shows don't count
     * as sales.
     *
     * @return array<string, mixed>
     */
    public function index(User $user, ?string $businessId = null): array
    {
        $bookings = fn (): Builder => Booking::query()
            ->accessibleBy($user)
            ->when(
                $businessId && $businessId !== "All",
                fn (Builder $query) => $query->where("business_id", $businessId)
            );

        $today = CarbonImmutable::today();

        $sales = fn (): Builder => $bookings()
            ->whereNotIn("status", [Booking::CANCELLED, Booking::NO_SHOW]);

        return [
            "businessesCount" => Business::query()
                ->accessibleBy($user)
                ->count(),
            "bookingsToday" => $sales()
                ->whereDate("starts_at", $today)
                ->count(),
            "salesToday" => (float) $sales()
                ->whereDate("starts_at", $today)
                ->sum("total"),
            "unpaidCompleted" => (float) $bookings()
                ->where("status", Booking::COMPLETED)
                ->whereNull("paid_at")
                ->sum("total"),
            "openBookings" => collect(Booking::OPEN_STATUSES)
                ->mapWithKeys(fn (string $status) => [$status => 0])
                ->merge($bookings()
                    ->open()
                    ->groupBy("status")
                    ->selectRaw("status, COUNT(*) as total")
                    ->pluck("total", "status")
                    ->map(fn ($total) => (int) $total)),
            "salesByDay" => $this->salesByDay($sales(), $today, "starts_at"),
            "topTreatments" => BookingTreatment::query()
                ->whereIn("booking_id", $sales()
                    ->whereBetween("starts_at", [$today->subDays(29), $today->endOfDay()])
                    ->select("bookings.id"))
                ->groupBy("name")
                ->selectRaw("name, COUNT(*) as bookings_count, SUM(price) as sales")
                ->orderByDesc("bookings_count")
                ->limit(5)
                ->get()
                ->map(fn (BookingTreatment $treatment) => [
                    "name" => $treatment->name,
                    "count" => (int) $treatment->bookings_count,
                    "sales" => (float) $treatment->sales,
                ]),
        ];
    }

    /**
     * Platform-wide numbers for the super admin.
     *
     * @return array<string, mixed>
     */
    public function platform(): array
    {
        $today = CarbonImmutable::today();

        return [
            "usersCount" => User::query()
                ->count(),
            "businessesCount" => Business::query()
                ->count(),
            "openBusinessesCount" => Business::query()
                ->where("is_open", true)
                ->get(["id", "is_open", "opening_hours"])
                ->filter(fn (Business $business) => $business->isOpenNow())
                ->count(),
            "bookingsToday" => Booking::query()
                ->whereDate("created_at", $today)
                ->count(),
            "salesToday" => (float) Booking::query()
                ->whereNotIn("status", [Booking::CANCELLED, Booking::NO_SHOW])
                ->whereDate("created_at", $today)
                ->sum("total"),
            "salesByDay" => $this->salesByDay(
                Booking::query()
                    ->whereNotIn("status", [Booking::CANCELLED, Booking::NO_SHOW]),
                $today
            ),
            "newUsers" => User::query()
                ->latest()
                ->limit(5)
                ->get(["id", "name", "email", "created_at"])
                ->map(fn (User $user) => [
                    "id" => $user->id,
                    "name" => $user->name,
                    "email" => $user->email,
                    "createdAt" => $user->created_at,
                ]),
        ];
    }

    /**
     * The last 7 days (oldest first) by when bookings were made, or by
     * `$column`, with days without bookings as 0.
     *
     * @param  Builder<Booking>  $bookings
     * @return array<int, array{date: string, bookings: int, sales: float}>
     */
    protected function salesByDay(Builder $bookings, CarbonImmutable $today, string $column = "created_at"): array
    {
        $totals = $bookings
            ->whereBetween($column, [$today->subDays(6), $today->endOfDay()])
            ->groupBy(DB::raw("DATE({$column})"))
            ->selectRaw("DATE({$column}) as day, COUNT(*) as bookings, SUM(total) as sales")
            ->get()
            ->keyBy("day");

        return collect(range(6, 0))
            ->map(fn (int $daysAgo) => $today->subDays($daysAgo))
            ->map(fn (CarbonImmutable $day) => [
                "date" => $day->toDateString(),
                "bookings" => (int) ($totals[$day->toDateString()]->bookings ?? 0),
                "sales" => (float) ($totals[$day->toDateString()]->sales ?? 0),
            ])
            ->all();
    }
}
