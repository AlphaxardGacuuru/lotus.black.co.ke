<?php

namespace App\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TreatmentCategoryResource extends JsonResource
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
            "parentId" => $this->parent_id,
            "name" => $this->name,
            "position" => (int) $this->position,
            "isAvailable" => (bool) $this->is_available,
            "treatments" => TreatmentResource::collection($this->whenLoaded("treatments")),
            "subcategories" => TreatmentCategoryResource::collection($this->whenLoaded("subcategories")),
        ];
    }
}
