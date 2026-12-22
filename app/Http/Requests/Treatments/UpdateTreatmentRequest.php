<?php

namespace App\Http\Requests\Treatments;

use App\Models\Treatment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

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
}
