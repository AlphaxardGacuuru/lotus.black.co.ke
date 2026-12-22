<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Business;
use App\Models\SpecialistTimeOff;
use App\Models\Treatment;
use App\Models\UserBusiness;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * When a business's specialists are free. A specialist is free for a booking when
 * the treatments fit in their hours (and the business's, at the business), they do
 * every treatment, they're not on time off, and no open booking holds them,
 * counting travel either side of home visits.
 *
 * A booking takes as long as its treatments together and needs as many
 * specialists as its most demanding treatment, all held for the whole time.
 */
class AvailabilityService
{
    /**
     * The start times on the date with enough specialists free, each with
     * who's free. With a specialist given, only times they're free.
     *
     * @param  Collection<int, Treatment>  $treatments
     * @return Collection<int, array{startsAt: CarbonImmutable, specialistIds: array<int, string>}>
     */
    public function slots(Business $business, Collection $treatments, CarbonInterface $date, string $visitType, ?UserBusiness $specialist = null): Collection
    {
        $day = CarbonImmutable::parse($date->format("Y-m-d"), $date->getTimezone());
        $context = $this->context($business, $treatments, $day, $visitType);
        $earliest = now()->addMinutes(Booking::MIN_NOTICE_MINUTES);

        return collect(range(0, 24 * 60 - Booking::SLOT_MINUTES, Booking::SLOT_MINUTES))
            ->map(fn (int $minutes) => $day->addMinutes($minutes))
            ->filter(fn (CarbonImmutable $startsAt) => $startsAt->greaterThanOrEqualTo($earliest))
            ->map(fn (CarbonImmutable $startsAt) => [
                "startsAt" => $startsAt,
                "specialistIds" => $this
                    ->free($context, $startsAt)
                    ->pluck("id")
                    ->all(),
            ])
            ->filter(fn (array $slot) => count($slot["specialistIds"]) >= $context["needed"]
                && (! $specialist || in_array($specialist->id, $slot["specialistIds"], true)))
            ->values();
    }

    /**
     * The specialists to book for a start time: the one the customer picked
     * (when they did) and then whoever has the least booked that day. Null
     * when not enough of them are free.
     *
     * @param  Collection<int, Treatment>  $treatments
     * @return Collection<int, UserBusiness>|null
     */
    public function assign(Business $business, Collection $treatments, CarbonInterface $startsAt, string $visitType, ?UserBusiness $preferred = null): ?Collection
    {
        $startsAt = CarbonImmutable::instance($startsAt);
        $context = $this->context($business, $treatments, $startsAt->startOfDay(), $visitType);
        $free = $this->free($context, $startsAt);

        if ($free->count() < $context["needed"] || ($preferred && ! $free->contains("id", $preferred->id))) {
            return null;
        }

        return $free
            ->sortBy(fn (UserBusiness $specialist) => [
                $specialist->id === $preferred?->id ? 0 : 1,
                $context["bookedMinutes"][$specialist->user_id] ?? 0,
                $specialist->user->name,
            ])
            ->take($context["needed"])
            ->values();
    }

    /**
     * How long the treatments take together, in minutes.
     *
     * @param  Collection<int, Treatment>  $treatments
     */
    public function durationOf(Collection $treatments): int
    {
        return (int) $treatments->sum("duration_minutes");
    }

    /**
     * How many specialists the treatments need at once.
     *
     * @param  Collection<int, Treatment>  $treatments
     */
    public function specialistsNeededFor(Collection $treatments): int
    {
        return (int) max(1, $treatments->max("specialists_required"));
    }

    /**
     * Everything needed to check specialists on a day, loaded once: who could
     * do the treatments, their time off, and the windows open bookings hold
     * them for.
     *
     * @param  Collection<int, Treatment>  $treatments
     * @return array{business: Business, day: CarbonImmutable, visitType: string, duration: int, needed: int, travel: int, specialists: Collection<int, UserBusiness>, timeOffs: Collection<string, Collection<int, SpecialistTimeOff>>, held: Collection<string, Collection<int, array{0: CarbonInterface, 1: CarbonInterface}>>, bookedMinutes: array<string, int>}
     */
    protected function context(Business $business, Collection $treatments, CarbonImmutable $day, string $visitType): array
    {
        $travel = $business->home_visit_travel_minutes;
        // Wide enough for treatments running past midnight and travel.
        $from = $day->subDay();
        $until = $day->addDays(2);

        $specialists = $business
            ->specialists()
            ->with(["user:id,name", "treatments:id", "business"])
            ->get()
            ->filter(fn (UserBusiness $specialist) => $specialist->doesTreatments($treatments->modelKeys()))
            ->values();

        $timeOffs = SpecialistTimeOff::query()
            ->whereIn("user_business_id", $specialists->modelKeys())
            ->where("starts_at", "<", $until)
            ->where("ends_at", ">", $from)
            ->get()
            ->groupBy("user_business_id");

        $bookings = Booking::query()
            ->with(["business", "specialists:id"])
            ->overlapping($from, $until)
            ->whereHas("specialists", fn ($query) => $query->whereIn("users.id", $specialists->pluck("user_id")))
            ->get();

        // Each specialist's held windows, from bookings at any business they work at.
        $held = $bookings
            ->flatMap(fn (Booking $booking) => $booking
                ->specialists
                ->map(fn ($user) => [$user->id, $booking->blockedWindow()]))
            ->groupBy(fn (array $entry) => $entry[0])
            ->map(fn (Collection $entries) => $entries->pluck(1));

        $bookedMinutes = $bookings
            ->filter(fn (Booking $booking) => $booking->starts_at->isSameDay($day))
            ->flatMap(fn (Booking $booking) => $booking
                ->specialists
                ->map(fn ($user) => [$user->id, $booking->durationMinutes()]))
            ->groupBy(fn (array $entry) => $entry[0])
            ->map(fn (Collection $entries) => $entries->sum(1))
            ->all();

        return [
            "business" => $business,
            "day" => $day,
            "visitType" => $visitType,
            "duration" => $this->durationOf($treatments),
            "needed" => $this->specialistsNeededFor($treatments),
            "travel" => $visitType === Booking::HOME_VISIT ? $travel : 0,
            "specialists" => $specialists,
            "timeOffs" => $timeOffs,
            "held" => $held,
            "bookedMinutes" => $bookedMinutes,
        ];
    }

    /**
     * The specialists free for the treatments starting then.
     *
     * @param  array<string, mixed>  $context
     * @return Collection<int, UserBusiness>
     */
    protected function free(array $context, CarbonImmutable $startsAt): Collection
    {
        $endsAt = $startsAt->addMinutes($context["duration"]);

        // At the business, the business must be open for the whole treatment.
        if ($context["visitType"] === Booking::ON_SITE
            && ! $this->fitsHours($context["business"]->bookingHoursOn($context["day"]), $context["day"], $startsAt, $endsAt)) {
            return collect();
        }

        $heldFrom = $startsAt->subMinutes($context["travel"]);
        $heldUntil = $endsAt->addMinutes($context["travel"]);

        return $context["specialists"]
            ->filter(fn (UserBusiness $specialist) => $this->fitsHours($specialist->hoursOn($context["day"]), $context["day"], $startsAt, $endsAt))
            ->reject(fn (UserBusiness $specialist) => $context["timeOffs"]
                ->get($specialist->id, collect())
                ->contains(fn (SpecialistTimeOff $timeOff) => $timeOff->starts_at->lessThan($endsAt)
                    && $timeOff->ends_at->greaterThan($startsAt)))
            ->reject(fn (UserBusiness $specialist) => $context["held"]
                ->get($specialist->user_id, collect())
                ->contains(fn (array $window) => $window[0]->lessThan($heldUntil)
                    && $window[1]->greaterThan($heldFrom)))
            ->values();
    }

    /**
     * Whether the treatment fits in the day's hours. Closing at or before
     * opening runs past midnight.
     *
     * @param  array{open: string, close: string}|null  $hours
     */
    protected function fitsHours(?array $hours, CarbonImmutable $day, CarbonImmutable $startsAt, CarbonImmutable $endsAt): bool
    {
        if (! $hours) {
            return false;
        }

        $opens = $day->setTimeFromTimeString($hours["open"]);
        $closes = $day->setTimeFromTimeString($hours["close"]);

        if ($closes->lessThanOrEqualTo($opens)) {
            $closes = $closes->addDay();
        }

        return $startsAt->greaterThanOrEqualTo($opens) && $endsAt->lessThanOrEqualTo($closes);
    }
}
