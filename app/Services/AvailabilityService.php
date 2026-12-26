<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingTreatment;
use App\Models\Business;
use App\Models\SpecialistTimeOff;
use App\Models\Treatment;
use App\Models\UserBusiness;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * When a business's specialists are free. A booking's treatments run one
 * after another from its start, each with as many specialists as it takes:
 * the ones the customer picked for it, then free specialists who do it.
 *
 * A specialist is free for a treatment when it fits in their hours, they do
 * it, they're not on time off, and no open booking holds them, counting
 * travel either side of home visits. At the business, the business must be
 * open for the whole booking.
 */
class AvailabilityService
{
    /**
     * The start times on the date when every treatment can be covered, with
     * the specialists picked for each (treatment id => user business ids).
     *
     * @param  Collection<int, Treatment>  $treatments  In the order they run.
     * @param  array<string, array<int, string>>  $picks
     * @return Collection<int, CarbonImmutable>
     */
    public function slots(
        Business $business,
        Collection $treatments,
        CarbonInterface $date,
        string $visitType,
        array $picks = []
    ): Collection {
        $day = CarbonImmutable::parse($date->format("Y-m-d"), $date->getTimezone());
        $context = $this->context($business, $treatments, $day, $visitType);
        $earliest = now()->addMinutes(Booking::MIN_NOTICE_MINUTES);

        return collect(range(0, 24 * 60 - Booking::SLOT_MINUTES, Booking::SLOT_MINUTES))
            ->map(fn(int $minutes) => $day->addMinutes($minutes))
            ->filter(fn(CarbonImmutable $startsAt) => $startsAt->greaterThanOrEqualTo($earliest))
            ->filter(fn(CarbonImmutable $startsAt) => $this->plan($context, $startsAt, $picks) !== null)
            ->values();
    }

    /**
     * The treatments laid out from the start time, each with the specialists
     * to book: the ones picked for it, then (for as many as it takes) the free
     * specialists who do it with the least booked that day (whoever did the
     * treatment before comes first, so the customer isn't handed over). Null
     * when a treatment can't be covered.
     *
     * @param  Collection<int, Treatment>  $treatments  In the order they run.
     * @param  array<string, array<int, string>>  $picks
     * @return Collection<int, array{treatment: Treatment, startsAt: CarbonImmutable, endsAt: CarbonImmutable, specialists: Collection<int, UserBusiness>}>|null
     */
    public function assign(
        Business $business,
        Collection $treatments,
        CarbonInterface $startsAt,
        string $visitType,
        array $picks = []
    ): ?Collection {
        $startsAt = CarbonImmutable::instance($startsAt);
        $context = $this->context($business, $treatments, $startsAt->startOfDay(), $visitType);

        return $this->plan($context, $startsAt, $picks);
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
     * Everything needed to check specialists on a day, loaded once: the
     * business's specialists, who does each treatment, their time off, and
     * the windows open bookings hold them for.
     *
     * @param  Collection<int, Treatment>  $treatments
     * @return array{business: Business, day: CarbonImmutable, visitType: string, treatments: EloquentCollection<int, Treatment>, duration: int, travel: int, specialists: EloquentCollection<int, UserBusiness>, timeOffs: Collection<string, Collection<int, SpecialistTimeOff>>, held: Collection<string, Collection<int, array{0: CarbonInterface, 1: CarbonInterface}>>, bookedMinutes: array<string, int>}
     */
    protected function context(
        Business $business,
        Collection $treatments,
        CarbonImmutable $day,
        string $visitType
    ): array {
        // Wide enough for treatments running past midnight and travel.
        $from = $day->subDay();
        $until = $day->addDays(2);

        $specialists = $business
            ->specialists()
            ->with(["user:id,name", "business"])
            ->get();

        $timeOffs = SpecialistTimeOff::query()
            ->whereIn("user_business_id", $specialists->modelKeys())
            ->where("starts_at", "<", $until)
            ->where("ends_at", ">", $from)
            ->get()
            ->groupBy("user_business_id");

        $booked = BookingTreatment::query()
            ->with(["booking.business", "specialists:id"])
            ->whereHas("booking", fn($query) => $query->overlapping($from, $until))
            ->whereHas("specialists", fn($query) => $query->whereIn("users.id", $specialists->pluck("user_id")))
            ->get();

        // Each specialist's held windows, from bookings at any business they work at.
        $held = $booked
            ->flatMap(fn(BookingTreatment $treatment) => $treatment
                ->specialists
                ->map(fn($user) => [$user->id, $treatment->blockedWindow()]))
            ->groupBy(fn(array $entry) => $entry[0])
            ->map(fn(Collection $entries) => $entries->pluck(1));

        $bookedMinutes = $booked
            ->filter(fn(BookingTreatment $treatment) => $treatment->starts_at->isSameDay($day))
            ->flatMap(fn(BookingTreatment $treatment) => $treatment
                ->specialists
                ->map(fn($user) => [$user->id, $treatment->duration_minutes]))
            ->groupBy(fn(array $entry) => $entry[0])
            ->map(fn(Collection $entries) => $entries->sum(1))
            ->all();

        return [
            "business" => $business,
            "day" => $day,
            "visitType" => $visitType,
            "treatments" => EloquentCollection::make($treatments->values()->all())
                ->loadMissing("specialists:id"),
            "duration" => $this->durationOf($treatments),
            "travel" => $visitType === Booking::HOME_VISIT ? $business->home_visit_travel_minutes : 0,
            "specialists" => $specialists,
            "timeOffs" => $timeOffs,
            "held" => $held,
            "bookedMinutes" => $bookedMinutes,
        ];
    }

    /**
     * The treatments laid out from the start time with their specialists, or
     * null when one of them can't be covered (see assign()).
     *
     * @param  array<string, mixed>  $context
     * @param  array<string, array<int, string>>  $picks
     * @return Collection<int, array{treatment: Treatment, startsAt: CarbonImmutable, endsAt: CarbonImmutable, specialists: Collection<int, UserBusiness>}>|null
     */
    protected function plan(array $context, CarbonImmutable $startsAt, array $picks): ?Collection
    {
        // At the business, the business must be open for the whole booking.
        if (
            $context["visitType"] === Booking::ON_SITE
            && ! $this->fitsHours($context["business"]->bookingHoursOn($context["day"]), $context["day"], $startsAt, $startsAt->addMinutes($context["duration"]))
        ) {
            return null;
        }

        return $context["treatments"]->reduce(function (?Collection $planned, Treatment $treatment) use ($context, $startsAt, $picks): ?Collection {
            if ($planned === null) {
                return null;
            }

            $from = $planned->isNotEmpty()
                ? $planned->last()["endsAt"]
                : $startsAt;
            $until = $from->addMinutes($treatment->duration_minutes);
            $picked = collect($picks[$treatment->id] ?? []);
            $before = $planned->last()["specialists"] ?? collect();

            $free = $context["specialists"]->filter(fn(UserBusiness $specialist) => $treatment->isDoneBy($specialist)
                && $this->isFree($context, $specialist, $from, $until));

            // Everyone picked must be free; the rest are filled in.
            if ($free->whereIn("id", $picked)->count() !== $picked->count()) {
                return null;
            }

            $specialists = $free
                ->sortBy(fn(UserBusiness $specialist) => [
                    $picked->contains($specialist->id) ? 0 : 1,
                    $before->contains("id", $specialist->id) ? 0 : 1,
                    $context["bookedMinutes"][$specialist->user_id] ?? 0,
                    $specialist->user->name,
                ])
                ->take($treatment->specialists_required)
                ->values();

            if ($specialists->count() !== $treatment->specialists_required) {
                return null;
            }

            return $planned->push([
                "treatment" => $treatment,
                "startsAt" => $from,
                "endsAt" => $until,
                "specialists" => $specialists,
            ]);
        }, collect());
    }

    /**
     * Whether the specialist can take a treatment then: it's in their hours,
     * they're not on time off, and no open booking holds them (with travel
     * either side of a home visit).
     *
     * @param  array<string, mixed>  $context
     */
    protected function isFree(array $context, UserBusiness $specialist, CarbonImmutable $startsAt, CarbonImmutable $endsAt): bool
    {
        $heldFrom = $startsAt->subMinutes($context["travel"]);
        $heldUntil = $endsAt->addMinutes($context["travel"]);

        return $this->fitsHours($specialist->hoursOn($context["day"]), $context["day"], $startsAt, $endsAt)
            && ! $context["timeOffs"]
                ->get($specialist->id, collect())
                ->contains(fn(SpecialistTimeOff $timeOff) => $timeOff->starts_at->lessThan($endsAt)
                    && $timeOff->ends_at->greaterThan($startsAt))
            && ! $context["held"]
                ->get($specialist->user_id, collect())
                ->contains(fn(array $window) => $window[0]->lessThan($heldUntil)
                    && $window[1]->greaterThan($heldFrom));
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
