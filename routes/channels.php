<?php

use App\Models\Business;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function($user, $id) {
    return (string) $user->id === (string) $id;
});

// The business's live booking queue: its owner, its staff and the Super Admin.
Broadcast::channel('business.{businessId}', function($user, $businessId) {
    $business = Business::query()
        ->find($businessId);

    return $business && ($user->isSuperAdmin() || $business->isManagedBy($user));
});
