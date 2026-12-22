<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Business extends Model
{
    use HasFactory, HasUuids;

    /**
     * The table's defaults, so a business that was just created has them too.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        "offers_on_site" => true,
        "offers_home_visits" => false,
        "home_visit_fee" => 0,
        "home_visit_travel_minutes" => 30,
        "specialist_selection" => self::CUSTOMER_PICKS_SPECIALIST,
        "cancellation_notice_hours" => 24,
        "is_open" => true,
    ];

    protected $casts = [
        "offers_on_site" => "boolean",
        "offers_home_visits" => "boolean",
        "home_visit_fee" => "float",
        "home_visit_travel_minutes" => "integer",
        "cancellation_notice_hours" => "integer",
        "is_open" => "boolean",
        "opening_hours" => "array",
    ];

    /**
     * The days opening_hours is keyed by, Monday first.
     *
     * @var array<int, string>
     */
    public const DAYS = ["mon", "tue", "wed", "thu", "fri", "sat", "sun"];

    /**
     * Customers pick their specialist, or "Any available".
     */
    public const CUSTOMER_PICKS_SPECIALIST = "customer";

    /**
     * The business's free specialists are assigned to each booking.
     */
    public const SPECIALIST_ASSIGNED = "assigned";

    /**
     * @var array<int, string>
     */
    public const SPECIALIST_SELECTIONS = [self::CUSTOMER_PICKS_SPECIALIST, self::SPECIALIST_ASSIGNED];

    /**
     * The hours used for bookings when the business hasn't set any.
     *
     * @var array{open: string, close: string}
     */
    public const DEFAULT_HOURS = ["open" => "08:00", "close" => "20:00"];

    protected static function booted(): void
    {
        static::creating(function (Business $business) {
            $business->slug ??= static::uniqueSlug($business->name);
        });
    }

    /**
     * Accesors.
     */
    protected function updatedAt(): Attribute
    {
        return Attribute::make(
            get: fn($value) => Carbon::parse($value)->format('d M Y'),
        );
    }

    protected function createdAt(): Attribute
    {
        return Attribute::make(
            get: fn($value) => Carbon::parse($value)->format('d M Y'),
        );
    }

    /*
     * Relationships
     */

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function userBusinesses()
    {
        return $this->hasMany(UserBusiness::class);
    }

    /**
     * Staff who can be booked for treatments.
     */
    public function specialists()
    {
        return $this->hasMany(UserBusiness::class)
            ->where("is_specialist", true);
    }

    public function treatments()
    {
        return $this->hasMany(Treatment::class);
    }

    /**
     * Every category, subcategories included.
     */
    public function treatmentCategories()
    {
        return $this->hasMany(TreatmentCategory::class)
            ->orderBy("position");
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    /*
     * Access
     */

    /**
     * Limit the query to the businesses the user may see: the ones they own
     * or are staff on (user_businesses), or every business for the Super
     * Admin.
     *
     * @param  Builder<Business>  $query
     */
    public function scopeAccessibleBy(Builder $query, User $user): void
    {
        if ($user->isSuperAdminForPortal()) {
            return;
        }

        $userBusinessIds = UserBusiness::query()
            ->select("business_id")
            ->where("user_id", $user->id);

        $query->where(function (Builder $query) use ($user, $userBusinessIds): void {
            $query
                ->where("businesses.user_id", $user->id)
                ->orWhereIn("businesses.id", $userBusinessIds);
        });
    }

    /**
     * Whether the user owns the business or is staff on it.
     */
    public function isManagedBy(User $user): bool
    {
        return $this->user_id === $user->id
            || $this->userBusinesses()
            ->where("user_id", $user->id)
            ->exists();
    }

    /*
     * Custom functions
     */

    /**
     * Where this business does treatments: Booking::ON_SITE, Booking::HOME_VISIT
     * or both.
     *
     * @return array<int, string>
     */
    public function visitTypes(): array
    {
        return collect([
            Booking::ON_SITE => $this->offers_on_site,
            Booking::HOME_VISIT => $this->offers_home_visits,
        ])
            ->filter()
            ->keys()
            ->all();
    }

    public function customerPicksSpecialist(): bool
    {
        return $this->specialist_selection === self::CUSTOMER_PICKS_SPECIALIST;
    }

    /**
     * Whether customers can book now: taking bookings is switched on, and
     * it's within today's hours (or last night's, when they run past
     * midnight). Without set hours, the switch alone decides.
     */
    public function isOpenNow(?CarbonInterface $at = null): bool
    {
        $at ??= now();

        return $this->is_open && ($this->opening_hours === null || $this->withinHours($at));
    }

    /**
     * When it next opens by its hours, for "Opens Tue 08:00". Null when it
     * has no set hours or no working days, or is switched off.
     */
    public function opensAt(?CarbonInterface $at = null): ?CarbonInterface
    {
        $at ??= now();

        if (! $this->is_open || $this->opening_hours === null) {
            return null;
        }

        return collect(range(0, 7))
            ->map(fn(int $offset) => $at->copy()->startOfDay()->addDays($offset))
            ->map(fn(CarbonInterface $day) => ($hours = $this->hoursOn($day))
                ? $day->copy()->setTimeFromTimeString($hours["open"])
                : null)
            ->filter(fn(?CarbonInterface $opening) => $opening?->greaterThan($at))
            ->first();
    }

    /**
     * The day's hours, or null for a day off.
     *
     * @return array{open: string, close: string}|null
     */
    public function hoursOn(CarbonInterface $day): ?array
    {
        return $this->opening_hours[self::DAYS[$day->dayOfWeekIso - 1]] ?? null;
    }

    /**
     * The day's hours for bookings: the set hours, or DEFAULT_HOURS every
     * day for a business without set hours. Null for a day off.
     *
     * @return array{open: string, close: string}|null
     */
    public function bookingHoursOn(CarbonInterface $day): ?array
    {
        return $this->opening_hours === null
            ? self::DEFAULT_HOURS
            : $this->hoursOn($day);
    }

    protected function withinHours(CarbonInterface $at): bool
    {
        $time = $at->format("H:i");
        $today = $this->hoursOn($at);
        $yesterday = $this->hoursOn($at->copy()->subDay());

        $openToday = $today && ($today["close"] > $today["open"]
            ? $time >= $today["open"] && $time < $today["close"]
            : $time >= $today["open"]);

        // Last night's hours that run past midnight.
        $openFromYesterday = $yesterday
            && $yesterday["close"] <= $yesterday["open"]
            && $time < $yesterday["close"];

        return $openToday || $openFromYesterday;
    }

    /**
     * The business a customer link points at: its id, or its slug for links
     * shared before businesses were linked by id.
     */
    public static function findForCustomers(string $key): self
    {
        return static::query()
            ->whereKey($key)
            ->orWhere("slug", $key)
            ->firstOrFail();
    }

    /**
     * "serenity-spa", or "serenity-spa-2" when that's taken.
     */
    public static function uniqueSlug(string $name, ?string $ignoreId = null): string
    {
        $base = Str::of($name)
            ->slug()
            ->whenEmpty(fn() => Str::of("business"))
            ->limit(60, "")
            ->toString();

        $taken = static::query()
            ->where(fn(Builder $query) => $query
                ->where("slug", $base)
                ->orWhere("slug", "LIKE", "{$base}-%"))
            ->when($ignoreId, fn(Builder $query) => $query->whereKeyNot($ignoreId))
            ->pluck("slug");

        if (! $taken->contains($base)) {
            return $base;
        }

        return collect(range(2, $taken->count() + 2))
            ->map(fn(int $suffix) => "{$base}-{$suffix}")
            ->first(fn(string $slug) => ! $taken->contains($slug));
    }
}
