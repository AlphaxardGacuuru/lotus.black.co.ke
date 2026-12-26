<?php

namespace App\Http\Resources;

use App\Models\Booking;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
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
            "number" => $this->number,
            "reference" => $this->reference(),
            "customerName" => $this->customer_name,
            "customerPhone" => $this->customer_phone,
            "customerEmail" => $this->customer_email,
            "visitType" => $this->visit_type,
            "address" => $this->address,
            "notes" => $this->notes,
            "startsAt" => $this->starts_at?->toIso8601String(),
            "endsAt" => $this->ends_at?->toIso8601String(),
            "durationMinutes" => $this->durationMinutes(),
            "status" => $this->status,
            "nextStatuses" => Booking::TRANSITIONS[$this->status] ?? [],
            "paymentMethod" => $this->payment_method,
            "isPaid" => (bool) $this->paid_at,
            "paidAt" => $this->paid_at?->toDateTimeString(),
            "subtotal" => (float) $this->subtotal,
            "homeVisitFee" => (float) $this->home_visit_fee,
            "serviceFee" => (float) $this->service_fee,
            "total" => (float) $this->total,
            "treatments" => $this->whenLoaded("bookingTreatments", fn () => $this
                ->bookingTreatments
                ->map(fn ($treatment) => [
                    "id" => $treatment->id,
                    "treatmentId" => $treatment->treatment_id,
                    "name" => $treatment->name,
                    "price" => (float) $treatment->price,
                    "durationMinutes" => (int) $treatment->duration_minutes,
                    "specialistsRequired" => (int) $treatment->specialists_required,
                    "startsAt" => $treatment->starts_at?->toIso8601String(),
                    "endsAt" => $treatment->ends_at?->toIso8601String(),
                    "specialists" => $treatment->relationLoaded("specialists")
                        ? $treatment
                            ->specialists
                            ->map(fn ($specialist) => [
                                "userId" => $specialist->id,
                                "name" => $specialist->name,
                                "avatar" => $specialist->avatar,
                            ])
                            ->values()
                        : [],
                ])
                ->values()),
            "specialists" => $this->whenLoaded("specialists", fn () => $this
                ->specialists
                ->map(fn ($specialist) => [
                    "userId" => $specialist->id,
                    "name" => $specialist->name,
                    "avatar" => $specialist->avatar,
                ])
                ->values()),
            // Staff names only when the business's view loaded them.
            $this->mergeWhen($this->relationLoaded("confirmedBy"), fn () => [
                "handledBy" => $this->handler()?->name,
                "steps" => $this->steps(),
            ]),
            "createdAt" => $this->created_at?->toDateTimeString(),
            "updatedAt" => $this->updated_at?->toDateTimeString(),
        ];
    }

    /**
     * What has happened to the booking so far, in order, each with when and
     * by whom (null for nobody recorded).
     *
     * @return array<int, array{step: string, at: ?string, by: ?string, byCustomer: bool}>
     */
    private function steps(): array
    {
        return collect([
            ["booked", $this->created_at, $this->customer_name, true],
            ["confirmed", $this->confirmed_at, $this->confirmedBy?->name, false],
            ["started", $this->started_at, $this->startedBy?->name, false],
            ["completed", $this->completed_at, $this->completedBy?->name, false],
            ["cancelled", $this->cancelled_at, $this->cancelledBy?->name, $this->cancelled_by !== null && $this->cancelled_by === $this->user_id],
            ["no_show", $this->no_show_at, $this->noShowBy?->name, false],
            ["paid", $this->paid_at, $this->paidBy?->name, false],
        ])
            ->filter(fn (array $step) => $step[1] !== null)
            ->sortBy(fn (array $step) => $step[1])
            ->map(fn (array $step) => [
                "step" => $step[0],
                "at" => $step[1]->toDateTimeString(),
                "by" => $step[2],
                "byCustomer" => $step[3],
            ])
            ->values()
            ->all();
    }
}
