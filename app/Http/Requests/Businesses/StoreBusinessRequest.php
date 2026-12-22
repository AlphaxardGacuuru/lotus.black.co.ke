<?php

namespace App\Http\Requests\Businesses;

use App\Models\Business;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreBusinessRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            "name" => ["required", "string", "max:255"],
            "location" => ["required", "string", "max:255"],
            "phone" => ["required", "string", "max:20"],
            "description" => ["nullable", "string", "max:1000"],
            ...self::bookingRules(),
            "isOpen" => ["sometimes", "boolean"],
            ...self::openingHoursRules(),
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [self::offersAVisitType(new Business)];
    }

    /**
     * Where treatments happen, home visits, how specialists are chosen and
     * the cancellation policy, shared with UpdateBusinessRequest.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function bookingRules(): array
    {
        return [
            "offersOnSite" => ["sometimes", "boolean"],
            "offersHomeVisits" => ["sometimes", "boolean"],
            "homeVisitFee" => ["sometimes", "nullable", "numeric", "min:0"],
            "homeVisitTravelMinutes" => ["sometimes", "integer", "between:0,240"],
            "specialistSelection" => ["sometimes", Rule::in(Business::SPECIALIST_SELECTIONS)],
            "cancellationPolicy" => ["sometimes", "nullable", "string", "max:2000"],
            "cancellationNoticeHours" => ["sometimes", "integer", "between:0,336"],
        ];
    }

    /**
     * A business offers bookings at its premises, home visits or both: switching
     * off the one it has left isn't allowed. Switches not sent keep the
     * business's value.
     */
    public static function offersAVisitType(Business $business): callable
    {
        return function(Validator $validator) use ($business): void {
            $data = $validator->getData();

            $offersOnSite = filter_var($data["offersOnSite"] ?? $business->offers_on_site, FILTER_VALIDATE_BOOLEAN);
            $offersHomeVisits = filter_var($data["offersHomeVisits"] ?? $business->offers_home_visits, FILTER_VALIDATE_BOOLEAN);

            if (! $offersOnSite && ! $offersHomeVisits) {
                $validator
                    ->errors()
                    ->add("offersOnSite", "Offer bookings at your premises, home visits or both.");
            }
        };
    }

    /**
     * Working days and hours, shared with UpdateBusinessRequest and specialists'
     * working hours (`$field`): null for no set hours, else each day (mon to
     * sun) as null for a day off or its opening and closing times. Closing
     * before opening runs past midnight.
     *
     * @return array<string, array<int, mixed>>
     */
    public static function openingHoursRules(string $field = "openingHours"): array
    {
        return [
            $field => ["sometimes", "nullable", "array:" . implode(",", Business::DAYS)],
            ...collect(Business::DAYS)
                ->mapWithKeys(fn (string $day) => [
                    "{$field}.{$day}" => ["nullable", "array:open,close"],
                    "{$field}.{$day}.open" => ["required_with:{$field}.{$day}", "date_format:H:i"],
                    "{$field}.{$day}.close" => ["required_with:{$field}.{$day}", "date_format:H:i", "different:{$field}.{$day}.open"],
                ])
                ->all(),
        ];
    }
}
