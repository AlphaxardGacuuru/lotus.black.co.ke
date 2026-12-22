<?php

namespace App\Events;

use App\Models\Booking;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A customer made a booking. Broadcast to the business's live bookings screens.
 */
class BookingCreatedEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Booking $booking) {}

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [new PrivateChannel("business.{$this->booking->business_id}")];
    }

    public function broadcastAs(): string
    {
        return "booking.created";
    }

    /**
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            "id" => $this->booking->id,
            "reference" => $this->booking->reference(),
            "customerName" => $this->booking->customer_name,
            "visitType" => $this->booking->visit_type,
            "address" => $this->booking->address,
            "startsAt" => $this->booking->starts_at->toIso8601String(),
            "total" => (float) $this->booking->total,
        ];
    }
}
