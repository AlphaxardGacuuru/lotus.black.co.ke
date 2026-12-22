<?php

namespace App\Http\Requests\Businesses;

use App\Models\Business;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateBusinessRequest extends FormRequest
{
    /**
     * Owners and staff may edit (BusinessPolicy::update()).
     */
    public function authorize(): bool
    {
        return $this->user()
            ->can("update", $this->business());
    }

    public function business(): Business
    {
        return once(fn () => Business::query()
            ->findOrFail($this->route("business")));
    }

    /**
     * Every field is optional; only the ones sent are changed.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            "name" => ["sometimes", "required", "string", "max:255"],
            "location" => ["sometimes", "required", "string", "max:255"],
            "phone" => ["sometimes", "required", "string", "max:20"],
            "description" => ["nullable", "string", "max:1000"],
            ...StoreBusinessRequest::bookingRules(),
            "isOpen" => ["sometimes", "boolean"],
            ...StoreBusinessRequest::openingHoursRules(),
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [StoreBusinessRequest::offersAVisitType($this->business())];
    }
}
