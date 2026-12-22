<?php

namespace App\Http\Requests\TreatmentCategories;

use App\Models\Business;
use App\Models\TreatmentCategory;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreTreatmentCategoryRequest extends FormRequest
{
    /**
     * Only someone managing the business adds to its menu.
     */
    public function authorize(): bool
    {
        $business = $this->business();

        return ! $business || $this->user()
            ->can("update", $business);
    }

    public function business(): ?Business
    {
        return once(fn () => Business::query()
            ->find($this->input("businessId")));
    }

    /**
     * The category it goes under, when it's a subcategory.
     */
    public function parent(): ?TreatmentCategory
    {
        return once(fn () => TreatmentCategory::query()
            ->find($this->input("parentId")));
    }

    /**
     * A subcategory goes under one of the business's top-level categories
     * (one level deep).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            "businessId" => ["required", "uuid", "exists:businesses,id"],
            "parentId" => [
                "nullable",
                "uuid",
                function(string $attribute, mixed $value, Closure $fail): void {
                    $parent = $this->parent();

                    if (! $parent || $parent->business_id !== $this->input("businessId") || $parent->parent_id) {
                        $fail("Pick one of this business's main categories.");
                    }
                },
            ],
            "name" => ["required", "string", "max:100"],
        ];
    }
}
