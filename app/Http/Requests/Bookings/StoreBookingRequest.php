<?php

namespace App\Http\Requests\Bookings;

use App\Models\Booking;
use App\Models\Business;
use App\Models\Treatment;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * A signed-in customer books treatments at a business for a start time they
 * picked from its free times. Where a home visit goes comes with each
 * booking, since it can change.
 */
class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function business(): Business
    {
        return once(fn () => Business::findForCustomers($this->route("business")));
    }

    /**
     * Bookings that don't say where are at the business.
     */
    protected function prepareForValidation(): void
    {
        $this->mergeIfMissing(["visitType" => Booking::ON_SITE]);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // Name and email come from the customer's (Google) account; the
            // phone from their profile, asked for only when it has none.
            "customerPhone" => [Rule::requiredIf(! $this->user()?->phone), "nullable", "string", "regex:/^\+?[0-9 ]{9,15}$/"],
            "visitType" => ["required", Rule::in(Booking::VISIT_TYPES)],
            "address" => ["exclude_unless:visitType," . Booking::HOME_VISIT, "required", "string", "max:255"],
            "notes" => ["nullable", "string", "max:500"],
            "paymentMethod" => ["required", Rule::in(Booking::PAYMENT_METHODS)],
            "startsAt" => ["required", "date"],
            "specialistId" => ["nullable", "uuid"],
            "treatmentIds" => ["required", "array", "min:1", "max:10"],
            "treatmentIds.*" => ["required", "uuid", "distinct"],
            // Agreed once, on sign up. Accounts made for staff never had the
            // chance, so they're asked on their first booking instead.
            "terms" => [Rule::excludeIf(fn () => $this->user()?->terms_accepted_at !== null), "accepted"],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            "customerPhone.regex" => "Enter a phone number like 0712 345 678.",
            "address.required" => "Enter the address for the home visit.",
            "startsAt.required" => "Pick a time.",
            "treatmentIds.required" => "Pick at least one treatment.",
            "terms.accepted" => "Please accept the Terms of Service and Privacy Policy to book.",
        ];
    }

    /**
     * The business must be taking bookings and offer the chosen visit, every
     * treatment must be on its menu and available, and the time must be
     * far enough ahead and not too far. Whether specialists are free then is
     * checked when booking, with the business locked (BookingService::place()).
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function(Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if (! $this->business()->is_open) {
                    $validator->errors()->add("startsAt", $this->business()->name . " isn't taking bookings right now.");

                    return;
                }

                if (! in_array($this->input("visitType"), $this->business()->visitTypes(), true)) {
                    $validator->errors()->add("visitType", $this->business()->name . ($this->input("visitType") === Booking::HOME_VISIT
                        ? " doesn't do home visits."
                        : " only does home visits."));

                    return;
                }

                $startsAt = CarbonImmutable::parse($this->input("startsAt"));

                $earliest = now()
                    ->addMinutes(Booking::MIN_NOTICE_MINUTES)
                    ->subMinute();

                if ($startsAt->lessThan($earliest)) {
                    $validator->errors()->add("startsAt", "That time has passed. Pick a later one.");

                    return;
                }

                if ($startsAt->greaterThan(now()->addDays(Booking::BOOKABLE_DAYS))) {
                    $validator->errors()->add("startsAt", "Bookings open " . Booking::BOOKABLE_DAYS . " days ahead.");

                    return;
                }

                $isTheirSpecialist = fn () => $this
                    ->business()
                    ->specialists()
                    ->whereKey($this->input("specialistId"))
                    ->exists();

                if ($this->filled("specialistId") && ! $isTheirSpecialist()) {
                    $validator->errors()->add("specialistId", "Pick one of " . $this->business()->name . "'s specialists.");

                    return;
                }

                $availableIds = Treatment::query()
                    ->where("business_id", $this->business()->id)
                    ->available()
                    ->whereIn("id", $this->input("treatmentIds"))
                    ->pluck("id");

                collect($this->input("treatmentIds"))
                    ->reject(fn (string $id) => $availableIds->contains($id))
                    ->keys()
                    ->each(fn (int $index) => $validator
                        ->errors()
                        ->add("treatmentIds.{$index}", "This treatment is no longer available."));
            },
        ];
    }
}
