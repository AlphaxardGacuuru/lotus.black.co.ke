<?php

namespace App\Http\Requests\Treatments;

use App\Models\Treatment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateTreatmentRequest extends FormRequest
{
    /**
     * Whoever manages the item's business (TreatmentPolicy::update()).
     */
    public function authorize(): bool
    {
        return $this->user()
            ->can("update", $this->treatment());
    }

    public function treatment(): Treatment
    {
        return once(fn () => Treatment::query()
            ->findOrFail($this->route("treatment")));
    }

    /**
     * Every field is optional; only the ones sent are changed.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return StoreTreatmentRequest::itemRules("sometimes");
    }

    /**
     * What's sent, else what the service has, must leave enough specialists
     * ticked for how many it takes.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            fn (Validator $validator) => $validator->errors()->isEmpty() && StoreTreatmentRequest::checkEnoughSpecialists(
                $validator,
                $this->has("specialistsRequired")
                    ? $this->integer("specialistsRequired")
                    : $this->treatment()->specialists_required,
                $this->has("specialistIds")
                    ? $this->input("specialistIds", [])
                    : $this
                        ->treatment()
                        ->specialists()
                        ->pluck("user_businesses.id")
                        ->all()
            ),
        ];
    }
}
