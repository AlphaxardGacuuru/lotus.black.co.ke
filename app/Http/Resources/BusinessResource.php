<?php

namespace App\Http\Resources;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BusinessResource extends JsonResource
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
            "userId" => $this->user_id,
            "ownerName" => $this->whenLoaded("user", fn () => $this->user?->name),
            "name" => $this->name,
            "slug" => $this->slug,
            "url" => url("/customer/businesses/{$this->id}"),
            "location" => $this->location,
            "phone" => $this->phone,
            "description" => $this->description,
            "offersOnSite" => (bool) $this->offers_on_site,
            "offersHomeVisits" => (bool) $this->offers_home_visits,
            "homeVisitFee" => (float) $this->home_visit_fee,
            "homeVisitTravelMinutes" => (int) $this->home_visit_travel_minutes,
            "specialistSelection" => $this->specialist_selection,
            "cancellationPolicy" => $this->cancellation_policy,
            "cancellationNoticeHours" => (int) $this->cancellation_notice_hours,
            "isOpen" => (bool) $this->is_open,
            "openingHours" => $this->opening_hours,
            "isOpenNow" => $this->isOpenNow(),
            "opensAt" => $this->opensAt()?->toIso8601String(),
            "treatmentsCount" => $this->whenCounted("treatments_count"),
            "openBookingsCount" => $this->whenCounted("open_bookings_count"),
            "createdAt" => $this->created_at,
        ];
    }
}
