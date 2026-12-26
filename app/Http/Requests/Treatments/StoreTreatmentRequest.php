<?php

namespace App\Http\Requests\Treatments;

use App\Models\Business;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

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
            // How many specialists it takes at once (two for a four-hand massage).
            "specialistsRequired" => ["sometimes", "integer", "between:1,20"],
            // The business's specialists who do it; none means any of them.
            "specialistIds" => ["sometimes", "array"],
            "specialistIds.*" => ["uuid", "distinct"],
            "isAvailable" => ["sometimes", "boolean"],
            "imageUploadId" => ["nullable", "integer", "exists:temporary_uploads,id"],
            "suggestedPhotoId" => ["nullable", "string", "regex:/^unsplash:[A-Za-z0-9_-]+$/"],
            "removeImage" => ["sometimes", "boolean"],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            fn (Validator $validator) => $validator->errors()->isEmpty() && self::checkEnoughSpecialists(
                $validator,
                $this->integer("specialistsRequired", 1),
                $this->input("specialistIds", [])
            ),
        ];
    }

    /**
     * A service limited to some specialists needs at least as many of them
     * as it takes at once, or nobody could ever be booked for it.
     *
     * @param  array<int, string>  $specialistIds
     */
    public static function checkEnoughSpecialists(Validator $validator, int $required, array $specialistIds): void
    {
        $ticked = count(array_unique($specialistIds));

        if ($ticked > 0 && $ticked < $required) {
            $validator->errors()->add("specialistIds", "It takes {$required} specialists at once. Tick at least {$required}, or none so any specialist can do it.");
        }
    }
}
