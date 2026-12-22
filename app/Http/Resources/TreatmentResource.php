<?php

namespace App\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TreatmentResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array|Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        return [
            "id" => $this->id,
            "businessId" => $this->business_id,
            "businessName" => $this->whenLoaded("business", fn () => $this->business?->name),
            "name" => $this->name,
            "treatmentCategoryId" => $this->treatment_category_id,
            "category" => $this->treatmentCategory?->name,
            "description" => $this->description,
            "image" => $this->imageUrl(),
            "imageCredit" => $this->image_credit,
            "price" => (float) $this->price,
            "durationMinutes" => (int) $this->duration_minutes,
            "specialistsRequired" => (int) $this->specialists_required,
            "position" => (int) $this->position,
            "isAvailable" => (bool) $this->is_available,
            "createdAt" => $this->created_at,
        ];
    }
}
