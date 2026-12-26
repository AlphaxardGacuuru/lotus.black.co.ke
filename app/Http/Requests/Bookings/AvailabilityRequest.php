<?php

namespace App\Http\Requests\Bookings;

use App\Models\Booking;
use App\Models\Business;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Anyone asks when a business is free for some of its treatments on a day,
 * with the specialists they picked for each.
 */
class AvailabilityRequest extends FormRequest
{
    use PicksSpecialists;

    public function authorize(): bool
    {
        return true;
    }

    public function business(): Business
    {
        return once(fn () => Business::findForCustomers($this->route("business")));
    }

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
            "date" => ["required", "date_format:Y-m-d", "after_or_equal:today", "before_or_equal:" . now()
                ->addDays(Booking::BOOKABLE_DAYS)
                ->toDateString()],
            "visitType" => ["required", Rule::in(Booking::VISIT_TYPES)],
            ...$this->specialistRules(),
            "treatmentIds" => ["required", "array", "min:1", "max:10"],
            "treatmentIds.*" => ["required", "uuid", "distinct"],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function(Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if ($this->treatments()->count() !== count($this->input("treatmentIds"))) {
                    $validator->errors()->add("treatmentIds", "Some of these treatments are no longer available.");

                    return;
                }

                $this->validatePicks($validator);
            },
        ];
    }
}
