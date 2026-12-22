<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    use HasFactory, HasUuids;

    public const PENDING = "pending";

    public const CONFIRMED = "confirmed";

    public const IN_PROGRESS = "in_progress";

    public const COMPLETED = "completed";

    public const CANCELLED = "cancelled";

    public const NO_SHOW = "no_show";

    /**
     * Every status, in the order a booking moves through them.
     *
     * @var array<int, string>
     */
    public const STATUSES = [
        self::PENDING,
        self::CONFIRMED,
        self::IN_PROGRESS,
        self::COMPLETED,
        self::CANCELLED,
        self::NO_SHOW,
    ];

    /**
     * The statuses a booking can move to from each status. Completed,
     * cancelled and no-show bookings are done.
     *
     * @var array<string, array<int, string>>
     */
    public const TRANSITIONS = [
        self::PENDING => [self::CONFIRMED, self::CANCELLED],
        self::CONFIRMED => [self::IN_PROGRESS, self::CANCELLED, self::NO_SHOW],
        self::IN_PROGRESS => [self::COMPLETED],
        self::COMPLETED => [],
        self::CANCELLED => [],
        self::NO_SHOW => [],
    ];

    /**
     * Bookings the business still has to deal with. They hold their specialists'
     * time.
     *
     * @var array<int, string>
     */
    public const OPEN_STATUSES = [self::PENDING, self::CONFIRMED, self::IN_PROGRESS];

    /**
     * How a customer pays after the treatment.
     *
     * @var array<int, string>
     */
    public const PAYMENT_METHODS = ["cash", "mpesa"];

    public const ON_SITE = "on_site";

    public const HOME_VISIT = "home_visit";

    /**
     * Where the treatment happens: at the business, or at the customer's address.
     * Each business offers one or both (Business::visitTypes()).
     *
     * @var array<int, string>
     */
    public const VISIT_TYPES = [self::ON_SITE, self::HOME_VISIT];

    /**
     * Start times are offered on this grid, in minutes.
     */
    public const SLOT_MINUTES = 15;

    /**
     * How soon a new booking can start, in minutes from now.
     */
    public const MIN_NOTICE_MINUTES = 60;

    /**
     * How many days ahead customers can book.
     */
    public const BOOKABLE_DAYS = 60;

    /**
     * The settings holding the platform's service fee, added to every
     * booking and set by the super admin: a flat amount (KES) or a
     * percentage of the treatments' subtotal.
     */
    public const SERVICE_FEE_SETTING = "service_fee";

    public const SERVICE_FEE_TYPE_SETTING = "service_fee_type";

    public const SERVICE_FEE_FLAT = "flat";

    public const SERVICE_FEE_PERCENTAGE = "percentage";

    /**
     * The step each status stamps (`{step}_at`, `{step}_by`).
     *
     * @var array<string, string>
     */
    public const STATUS_STEPS = [
        self::CONFIRMED => "confirmed",
        self::IN_PROGRESS => "started",
        self::COMPLETED => "completed",
        self::CANCELLED => "cancelled",
        self::NO_SHOW => "no_show",
    ];

    /**
     * The staff on each step, loaded with every booking the business sees.
     *
     * @var array<int, string>
     */
    public const STEP_USERS = [
        "confirmedBy:id,name",
        "startedBy:id,name",
        "completedBy:id,name",
        "cancelledBy:id,name",
        "noShowBy:id,name",
        "paidBy:id,name",
    ];

    protected $casts = [
        "starts_at" => "datetime",
        "ends_at" => "datetime",
        "subtotal" => "float",
        "home_visit_fee" => "float",
        "service_fee" => "float",
        "total" => "float",
        "paid_at" => "datetime",
        "confirmed_at" => "datetime",
        "started_at" => "datetime",
        "completed_at" => "datetime",
        "cancelled_at" => "datetime",
        "no_show_at" => "datetime",
        "reminded_day_before_at" => "datetime",
        "reminded_soon_at" => "datetime",
        "terms_accepted_at" => "datetime",
    ];

    /**
     * How new bookings' service fee is worked out now: flat (KES) or a
     * percentage, and the amount or rate, never below zero.
     *
     * @return array{type: string, value: float}
     */
    public static function serviceFeeRule(): array
    {
        return [
            "type" => Setting::valueOf(self::SERVICE_FEE_TYPE_SETTING) === self::SERVICE_FEE_PERCENTAGE
                ? self::SERVICE_FEE_PERCENTAGE
                : self::SERVICE_FEE_FLAT,
            "value" => max(0, round((float) Setting::valueOf(self::SERVICE_FEE_SETTING, 0), 2)),
        ];
    }

    /**
     * The service fee (KES) a new booking with this subtotal pays now.
     */
    public static function serviceFeeFor(float $subtotal): float
    {
        $rule = self::serviceFeeRule();

        return $rule["type"] === self::SERVICE_FEE_PERCENTAGE
            ? round($subtotal * $rule["value"] / 100, 2)
            : $rule["value"];
    }

    /**
     * At the customer's address rather than at the business.
     */
    public function isHomeVisit(): bool
    {
        return $this->visit_type === self::HOME_VISIT;
    }

    /*
     * Relationships
     */

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function bookingTreatments()
    {
        return $this->hasMany(BookingTreatment::class);
    }

    /**
     * The specialists booked for it, as users so past bookings keep them
     * after they leave the business.
     */
    public function specialists()
    {
        return $this->belongsToMany(User::class, "booking_specialists")
            ->withTimestamps();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function confirmedBy()
    {
        return $this->belongsTo(User::class, "confirmed_by");
    }

    public function startedBy()
    {
        return $this->belongsTo(User::class, "started_by");
    }

    public function completedBy()
    {
        return $this->belongsTo(User::class, "completed_by");
    }

    public function cancelledBy()
    {
        return $this->belongsTo(User::class, "cancelled_by");
    }

    public function noShowBy()
    {
        return $this->belongsTo(User::class, "no_show_by");
    }

    public function paidBy()
    {
        return $this->belongsTo(User::class, "paid_by");
    }

    /*
     * Scopes
     */

    /**
     * Bookings on the businesses the user owns or is staff on (every booking for
     * the Super Admin).
     *
     * @param  Builder<Booking>  $query
     */
    public function scopeAccessibleBy(Builder $query, User $user): void
    {
        $query->whereIn("bookings.business_id", Business::query()
            ->accessibleBy($user)
            ->select("businesses.id"));
    }

    /**
     * Bookings the user made while signed in: what the customer portal shows.
     *
     * @param  Builder<Booking>  $query
     */
    public function scopePlacedBy(Builder $query, User $user): void
    {
        $query->where("bookings.user_id", $user->id);
    }

    /**
     * Bookings completed on the given day.
     *
     * @param  Builder<Booking>  $query
     */
    public function scopeCompletedOn(Builder $query, \DateTimeInterface $date): void
    {
        $query
            ->where("status", self::COMPLETED)
            ->whereDate("completed_at", $date);
    }

    /**
     * @param  Builder<Booking>  $query
     */
    public function scopeOpen(Builder $query): void
    {
        $query->whereIn("status", self::OPEN_STATUSES);
    }

    /**
     * Open bookings whose treatment time overlaps the given window. Callers
     * widen the window to cover travel either side of home visits.
     *
     * @param  Builder<Booking>  $query
     */
    public function scopeOverlapping(Builder $query, CarbonInterface $from, CarbonInterface $until): void
    {
        $query
            ->open()
            ->where("starts_at", "<", $until)
            ->where("ends_at", ">", $from);
    }

    /*
     * Custom functions
     */

    /**
     * Whether the booking may move to the given status from where it is now.
     */
    public function canMoveTo(string $status): bool
    {
        return in_array($status, self::TRANSITIONS[$this->status] ?? [], true);
    }

    /**
     * Stamp the step the status belongs to with when and by whom.
     */
    public function stampStep(string $status, User $user): void
    {
        $step = self::STATUS_STEPS[$status] ?? null;

        if ($step) {
            $this->{"{$step}_at"} = now();
            $this->{"{$step}_by"} = $user->id;
        }
    }

    /**
     * Who is handling the booking at its current status: whoever moved it
     * there (nobody yet for a new booking).
     */
    public function handler(): ?User
    {
        $step = self::STATUS_STEPS[$this->status] ?? null;

        $relation = str($step)
            ->camel()
            ->append("By")
            ->toString();

        return $step ? $this->{$relation} : null;
    }

    /**
     * How long the treatments take, in minutes.
     */
    public function durationMinutes(): int
    {
        return (int) $this->starts_at->diffInMinutes($this->ends_at);
    }

    /**
     * When the specialists are held from and until: the treatment, plus the
     * business's travel time either side of a home visit.
     *
     * @return array{0: CarbonInterface, 1: CarbonInterface}
     */
    public function blockedWindow(): array
    {
        $travel = $this->isHomeVisit() ? $this->business->home_visit_travel_minutes : 0;

        return [
            $this->starts_at
                ->copy()
                ->subMinutes($travel),
            $this->ends_at
                ->copy()
                ->addMinutes($travel),
        ];
    }

    /**
     * Whether the customer can still cancel it themselves: it's open, hasn't
     * started, and it's at least the business's notice period before it starts.
     * Later than that, the business's cancellation policy applies and the business
     * cancels it.
     */
    public function cancellableByCustomer(?CarbonInterface $at = null): bool
    {
        $at ??= now();

        return in_array($this->status, [self::PENDING, self::CONFIRMED], true)
            && $at->lessThanOrEqualTo($this->cancellableUntil());
    }

    /**
     * The last moment the customer can cancel it themselves.
     */
    public function cancellableUntil(): CarbonInterface
    {
        return $this->starts_at
            ->copy()
            ->subHours($this->business->cancellation_notice_hours);
    }

    /**
     * Minutes between two of the booking's times, if both happened.
     */
    public function minutesBetween(?CarbonInterface $from, ?CarbonInterface $to): ?int
    {
        return $from && $to
            ? (int) round($from->diffInMinutes($to))
            : null;
    }

    /**
     * "#0007": the business's own running number.
     */
    public function reference(): string
    {
        return "#" . str_pad((string) $this->number, 4, "0", STR_PAD_LEFT);
    }

    /**
     * "Sat 21 Dec, 14:00": when it starts, for messages.
     */
    public function startsAtLabel(): string
    {
        return $this->starts_at->format("D j M, H:i");
    }

    /**
     * Where the customer follows the booking: the booking's UUID is the key.
     */
    public function trackingUrl(): string
    {
        return url("/customer/bookings/{$this->id}");
    }
}
