<?php

namespace App\Http\Requests\Treatments;

use App\Models\Business;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreTreatmentRequest extends FormRequest
{
    /**
     * Only someone managing the business adds to its services.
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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            "businessId" => ["required", "uuid", "exists:businesses,id"],
            ...self::itemRules(),
        ];
    }

    /**
     * Rules shared with UpdateTreatmentRequest.
     *
     * @return array<string, array<int, string>>
     */
    public static function itemRules(string $presence = "required"): array
    {
        return [
            "name" => [$presence, "string", "max:255"],
            "treatmentCategoryId" => ["nullable", "uuid", "exists:treatment_categories,id"],
            "category" => ["nullable", "string", "max:100"],
            "description" => ["nullable", "string", "max:1000"],
            "price" => [$presence, "numeric", "min:0"],
            "durationMinutes" => [$presence, "integer", "between:5,600"],
            "specialistsRequired" => ["sometimes", "integer", "between:1,2"],
            "isAvailable" => ["sometimes", "boolean"],
            "imageUploadId" => ["nullable", "integer", "exists:temporary_uploads,id"],
            "suggestedPhotoId" => ["nullable", "string", "regex:/^unsplash:[A-Za-z0-9_-]+$/"],
            "removeImage" => ["sometimes", "boolean"],
        ];
    }
}
