<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

/**
 * Whoever manages the booking's business works through its bookings. The Super
 * Admin may do anything.
 */
class BookingPolicy
{
    public function before(User $user): ?bool
    {
        return $user->isSuperAdmin() ? true : null;
    }

    public function view(User $user, Booking $booking): bool
    {
        return $booking->business->isManagedBy($user);
    }

    public function update(User $user, Booking $booking): bool
    {
        return $booking->business->isManagedBy($user);
    }
}
