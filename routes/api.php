<?php

use App\Http\Controllers\AiUsageController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\BusinessController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FilePondController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\PublicBusinessController;
use App\Http\Controllers\PushActionController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\ReferralController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SpecialistTimeOffController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\SupportInboxController;
use App\Http\Controllers\SupportTicketController;
use App\Http\Controllers\TreatmentCategoryController;
use App\Http\Controllers\TreatmentController;
use App\Http\Controllers\TreatmentPhotoController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
 */

// Registration and password resets are served by routes/auth.php
// (POST /register, POST /reset-password), which is what the SPA calls.

Route::middleware('auth:sanctum')->get('/user', function(Request $request) {
    return $request->user();
});

Route::middleware('auth:sanctum')->group(function() {

    Route::get('auth', [UserController::class, 'auth']);

    // Before the resources, so "reorder" isn't read as an id.
    Route::put('treatment-categories/reorder', [TreatmentCategoryController::class, 'reorder']);
    Route::put('treatments/reorder', [TreatmentController::class, 'reorder']);
    Route::post('treatments/{id}/duplicate', [TreatmentController::class, 'duplicate'])
        ->whereUuid('id');
    Route::post('treatments/photos/suggest', [TreatmentPhotoController::class, 'suggest'])
        ->middleware('throttle:20,1');

    Route::apiResource('treatment-categories', TreatmentCategoryController::class)->except(['show']);

    Route::get('staff/users', [StaffController::class, 'users']);
    Route::get('staff/{id}/time-offs', [SpecialistTimeOffController::class, 'index']);
    Route::post('staff/{id}/time-offs', [SpecialistTimeOffController::class, 'store']);
    Route::delete('staff/{id}/time-offs/{timeOffId}', [SpecialistTimeOffController::class, 'destroy']);

    Route::apiResources([
        "businesses" => BusinessController::class,
        "treatments" => TreatmentController::class,
        "staff" => StaffController::class,
        "notifications" => NotificationController::class,
    ]);

    /*
    * Support: the user's one help chat, answered by the AI assistant
    */
    Route::get('support-tickets/mine', [SupportTicketController::class, 'mine']);
    Route::post('support-tickets', [SupportTicketController::class, 'store'])
        ->middleware('throttle:6,1');
    Route::get('support-tickets/pending', [SupportTicketController::class, 'pending']);
    Route::get('support-tickets/{id}', [SupportTicketController::class, 'show'])
        ->whereUuid('id');
    Route::post('support-tickets/{id}/messages', [SupportTicketController::class, 'storeMessage'])
        ->whereUuid('id')
        ->middleware('throttle:10,1');
    Route::post('support-tickets/{id}/close', [SupportTicketController::class, 'close'])
        ->whereUuid('id');

    Route::apiResource('bookings', BookingController::class)->only(['index', 'show', 'update']);

    // Read-only for business owners (staff role pickers, app settings) and
    // their own account; changing them is for the platform owner (see below).
    Route::apiResource('users', UserController::class)->only(['show', 'update']);
    Route::apiResource('roles', RoleController::class)->only(['index', 'show']);
    Route::apiResource('permissions', PermissionController::class)->only(['index', 'show']);
    Route::apiResource('settings', SettingController::class)->only(['index', 'show']);

    /*
    * Referrals: the user's own link and the people they referred
    */
    Route::get('referrals/mine', [ReferralController::class, 'mine']);
    Route::post('referrals', [ReferralController::class, 'store']);

    /*
    * Dashboard
    */
    Route::get("dashboard", [DashboardController::class, "index"]);

    /*
    * Push notifications & onboarding
    */
    Route::post('push-subscriptions', [PushSubscriptionController::class, 'store']);
    Route::delete('push-subscriptions', [PushSubscriptionController::class, 'destroy']);
    Route::post('onboarding/permissions', [OnboardingController::class, 'completePermissions']);
    Route::post('onboarding/referral', [OnboardingController::class, 'completeReferral']);
    Route::post('onboarding/pwa-installed', [OnboardingController::class, 'recordPwaInstalled']);

});

/*
 * Platform owner only (User::isSuperAdmin()): every user, roles, settings
 * and referrals.
 */
Route::middleware(['auth:sanctum', 'super-admin'])->group(function() {
    Route::apiResource('users', UserController::class)->only(['index', 'store', 'destroy']);
    Route::apiResource('roles', RoleController::class)->except(['index', 'show']);
    Route::apiResource('permissions', PermissionController::class)->except(['index', 'show']);
    Route::apiResource('settings', SettingController::class)->except(['index', 'show']);
    Route::get('referrals', [ReferralController::class, 'index']);
    Route::get('super/dashboard', [DashboardController::class, 'platform']);

    /*
    * Support inbox and what the AI agents cost
    */
    Route::prefix('super')
        ->group(function() {
            Route::get('support-tickets', [SupportInboxController::class, 'index']);
            Route::get('support-tickets/drafts/{id}', [SupportInboxController::class, 'showDraft']);
            Route::get('support-tickets/{supportTicket}', [SupportInboxController::class, 'show']);
            Route::post('support-tickets/{supportTicket}/messages', [SupportInboxController::class, 'storeMessage']);
            Route::post('support-tickets/{supportTicket}/drafts', [SupportInboxController::class, 'draft']);
            Route::put('support-tickets/{supportTicket}/status', [SupportInboxController::class, 'updateStatus']);

            Route::get('ai-usage', [AiUsageController::class, 'index']);
            Route::put('ai-usage/settings', [AiUsageController::class, 'updateSettings']);
        });
});

/*
 * Customers: anyone can see a business's treatments and free times and follow a
 * booking by its id, but booking and cancelling need an account.
 */
Route::prefix('public')
    ->group(function() {
        Route::get('businesses', [PublicBusinessController::class, 'index']);
        Route::get('businesses/{business}', [PublicBusinessController::class, 'show']);
        Route::get('businesses/{business}/availability', [PublicBusinessController::class, 'availability'])
            ->middleware('throttle:60,1');
        Route::post('businesses/{business}/bookings', [PublicBusinessController::class, 'storeBooking'])
            ->middleware(['auth:sanctum', 'throttle:10,1']);
        Route::get('bookings/{id}', [PublicBusinessController::class, 'showBooking'])
            ->whereUuid('id');
        Route::post('bookings/{id}/cancel', [PublicBusinessController::class, 'cancelBooking'])
            ->whereUuid('id')
            ->middleware(['auth:sanctum', 'throttle:10,1']);
    });

/*
 * Customer portal: the bookings the user placed while signed in
 */
Route::prefix('customer')
    ->middleware('auth:sanctum')
    ->controller(CustomerController::class)
    ->group(function() {
        Route::get('dashboard', 'dashboard');
        Route::get('bookings', 'bookings');
    });

/*
 * Filepond Controller
 */
Route::prefix('filepond')
    ->middleware('auth:sanctum')
    ->controller(FilePondController::class)
    ->group(function() {
        // User (self or super admin; checked in the controller)
        Route::post('avatar/{id}', 'updateAvatar');

        // Temporary uploads a record claims when it's saved (menu photos)
        Route::post('uploads', 'storeUpload');
        Route::delete('uploads/{id}', 'destroyUpload');

        // Support Tickets (uploader only, for deletes)
        Route::post('support-tickets/attachments', 'storeSupportTicketAttachment');
        Route::delete('support-tickets/attachments/{id}', 'destroySupportTicketAttachment');
    });

// Background buttons on web push notifications. The signature stands in
// for the user's token, since the service worker doesn't have it.
Route::prefix('push-actions/{user}')
    ->middleware(['signed:relative', 'throttle:30,1'])
    ->name('push-actions.')
    ->controller(PushActionController::class)
    ->group(function() {
        Route::post('notifications/{category}/turn-off', 'turnOffNotification')
            ->name('notifications.turn-off');
    });
