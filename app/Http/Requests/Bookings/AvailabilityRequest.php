<?php

namespace App\Http\Requests\Bookings;

use App\Models\Booking;
use App\Models\Business;
use App\Models\Treatment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Anyone asks when a business is free for some of its treatments on a day.
 */
class AvailabilityRequest extends FormRequest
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
     * The chosen treatments, available ones on this business's menu only.
     *
     * @return Collection<int, Treatment>
     */
    public function treatments(): Collection
    {
        return once(fn () => Treatment::query()
            ->where("business_id", $this->business()->id)
            ->available()
            ->whereIn("id", $this->input("treatmentIds", []))
            ->get());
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
            "specialistId" => ["nullable", "uuid"],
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
                if ($validator->errors()->isEmpty() && $this->treatments()->count() !== count($this->input("treatmentIds"))) {
                    $validator->errors()->add("treatmentIds", "Some of these treatments are no longer available.");
                }
            },
        ];
    }
}
