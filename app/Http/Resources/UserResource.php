<?php

namespace App\Http\Resources;

use App\Enums\NotificationCategory;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  Request  $request
     * @return array|Arrayable|\JsonSerializable
     */
    public function toArray($request)
    {
        $userRoles = [
            "userId" => $this->id,
            "roles" => $this->roles,
        ];

        $userBusinessRoles = $this
            ->userBusinesses
            ->map(fn ($userBusiness) => [
                "businessId" => $userBusiness->business_id,
                "roles" => $userBusiness->roles,
            ]);

        $userRoleNames = [
            "userId" => $this->id,
            "roleNames" => $this->getRoleNames(),
        ];

        $userBusinessRoleNames = $this
            ->userBusinesses
            ->map(fn ($userBusiness) => [
                "businessId" => $userBusiness->business_id,
                "roleNames" => $userBusiness->getRoleNames(),
            ])
            ->values();

        // Same portal split as User::notificationCategories(), but read from
        // the relations loaded above, so a list of users costs no extra
        // queries per row.
        $portal = $this->businesses->isNotEmpty() || $this->userBusinesses->isNotEmpty()
            ? "admin"
            : "customer";

        $emailNotifications = collect(NotificationCategory::cases())
            ->filter(fn (NotificationCategory $category) => $category->portal() === $portal)
            ->filter(fn (NotificationCategory $category) => $this->wantsNotification($category, "email"))
            ->map(fn (NotificationCategory $category) => $category->label())
            ->values();

        return [
            "id" => $this->id,
            "name" => $this->name,
            "email" => $this->email,
            "phone" => $this->phone,
            "address" => $this->address,
            "gender" => $this->gender,
            "avatar" => $this->avatar,
            "accountType" => $this->account_type,
            "emailVerifiedAt" => $this->email_verified_at,
            "settings" => $this->settings,
            "businessIds" => $this
                ->businesses
                ->pluck("id"),
            "assignedBusinessIds" => $this
                ->userBusinesses
                ->pluck("business_id"),
            "roles" => [$userRoles, ...$userBusinessRoles],
            "roleNames" => [$userRoleNames, ...$userBusinessRoleNames],
            "permissions" => $this
                ->userBusinesses
                ->flatMap(fn ($userBusiness) => $userBusiness
                    ->getAllPermissions()
                    ->pluck('name'))
                ->unique()
                ->values(),
            "twoFactorEnabled" => $this->hasTwoFactorEnabled(),
            "pushSubscriptionsCount" => $this->push_subscriptions_count ?? $this
                ->pushSubscriptions()
                ->count(),
            "emailNotifications" => $emailNotifications,
            "termsAcceptedAt" => $this->terms_accepted_at?->toDateTimeString(),
            "createdAt" => $this->created_at,
        ];
    }
}
