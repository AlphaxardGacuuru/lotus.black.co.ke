<?php

namespace App\Ai;

use App\Models\Booking;
use App\Models\Business;
use App\Models\User;
use App\Models\UserBusiness;
use Carbon\Carbon;
use Carbon\CarbonInterface;

/**
 * What the support assistant may know about the user it's talking to:
 * their own account, businesses and bookings only, read-only, as plain text
 * for the prompt. Recent records only, to keep the prompt (and the bill)
 * small.
 */
class SupportUserContext
{
    private const RECENT = 5;

    public function __construct(protected User $user) {}

    public function render(): string
    {
        return collect([
            $this->account(),
            $this->businesses(),
            $this->staffOn(),
            $this->bookingsPlaced(),
        ])
            ->filter()
            ->implode("\n\n");
    }

    private function account(): string
    {
        $user = $this->user;

        return collect([
            '## Account',
            "- Name: {$user->name}",
            // created_at has a display accessor on User, so read the raw value.
            '- Joined: ' . $this->date($user->getRawOriginal('created_at')),
            '- Phone number on profile: ' . ($user->phone ? 'yes' : 'no'),
            '- Signs in with Google: ' . ($user->google_id ? 'yes' : 'no'),
        ])
            ->implode("\n");
    }

    private function businesses(): ?string
    {
        return $this->section(
            'Businesses the user owns',
            $this->user
                ->businesses()
                ->withCount(['treatments', 'specialists', 'bookings'])
                ->latest()
                ->limit(self::RECENT)
                ->get()
                ->map(fn (Business $business) => sprintf(
                    '%s (%s): %s, %d services, %d specialists, %d bookings in total, %d still open, offers %s, home visit fee KES %s, %s, customers can cancel until %d hours before, booking page %s',
                    $business->name,
                    $business->location,
                    match (true) {
                        ! $business->is_open => 'switched off, so customers can\'t book',
                        $business->isOpenNow() => 'open now',
                        default => 'closed now by its opening hours',
                    },
                    $business->treatments_count,
                    $business->specialists_count,
                    $business->bookings_count,
                    $business->bookings()
                        ->open()
                        ->count(),
                    collect($business->visitTypes())
                        ->map(fn (string $visitType) => $visitType === Booking::HOME_VISIT ? 'home visits' : 'treatments at the business')
                        ->implode(' and '),
                    $business->home_visit_fee,
                    $business->customerPicksSpecialist() ? 'customers pick their specialist' : 'specialists are assigned to bookings',
                    $business->cancellation_notice_hours,
                    url("/customer/businesses/{$business->slug}"),
                ))
                ->all(),
        );
    }

    private function staffOn(): ?string
    {
        return $this->section(
            "Other people's businesses the user is staff on",
            $this->user
                ->userBusinesses()
                ->with(['business', 'roles'])
                ->limit(self::RECENT)
                ->get()
                ->filter(fn (UserBusiness $userBusiness) => $userBusiness->business !== null)
                ->map(fn (UserBusiness $userBusiness) => sprintf(
                    '%s, role: %s',
                    $userBusiness->business->name,
                    $userBusiness->roles
                        ->pluck('name')
                        ->implode(', ') ?: 'none',
                ))
                ->all(),
        );
    }

    private function bookingsPlaced(): ?string
    {
        return $this->section(
            'Recent bookings the user made as a customer',
            Booking::query()
                ->placedBy($this->user)
                ->with('business')
                ->latest()
                ->limit(self::RECENT)
                ->get()
                ->map(fn (Booking $booking) => sprintf(
                    'For %s: %s at %s, KES %s, %s, status %s',
                    $this->date($booking->getRawOriginal('starts_at')),
                    $booking->reference(),
                    $booking->business?->name ?? 'a deleted business',
                    $booking->total,
                    $booking->payment_method === 'mpesa' ? 'M-Pesa' : 'cash',
                    str_replace('_', ' ', $booking->status),
                ))
                ->all(),
        );
    }

    /**
     * @param  array<int, string>  $lines
     */
    private function section(string $title, array $lines): ?string
    {
        if ($lines === []) {
            return null;
        }

        return collect($lines)
            ->map(fn (string $line) => "- {$line}")
            ->prepend("## {$title}")
            ->implode("\n");
    }

    private function date(CarbonInterface|string|null $date): string
    {
        if (blank($date)) {
            return 'unknown';
        }

        return Carbon::parse($date)
            ->timezone('Africa/Nairobi')
            ->format('D j M Y, g:ia');
    }
}
