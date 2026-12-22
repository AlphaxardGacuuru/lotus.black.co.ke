<?php

namespace App\Http\Requests\TreatmentCategories;

use App\Http\Services\TreatmentCategoryService;
use App\Models\TreatmentCategory;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTreatmentCategoryRequest extends FormRequest
{
    /**
     * Whoever manages the category's business (TreatmentCategoryPolicy::update()).
     */
    public function authorize(): bool
    {
        return $this->user()
            ->can("update", $this->treatmentCategory());
    }

    public function treatmentCategory(): TreatmentCategory
    {
        return once(fn () => TreatmentCategory::query()
            ->findOrFail($this->route("treatment_category")));
    }

    /**
     * Every field is optional; only the ones sent are changed. A new name
     * can't be one its siblings already have.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            "name" => [
                "sometimes",
                "required",
                "string",
                "max:100",
                function(string $attribute, mixed $value, Closure $fail): void {
                    $taken = TreatmentCategory::query()
                        ->where("business_id", $this->treatmentCategory()->business_id)
                        ->where("parent_id", $this->treatmentCategory()->parent_id)
                        ->whereKeyNot($this->treatmentCategory()->id)
                        ->whereRaw("LOWER(name) = ?", [mb_strtolower(TreatmentCategoryService::clean($value))])
                        ->exists();

                    if ($taken) {
                        $fail("There's already a category with that name.");
                    }
                },
            ],
            "isAvailable" => ["sometimes", "boolean"],
        ];
    }
}
