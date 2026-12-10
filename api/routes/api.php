<?php

use App\Enums\UserRole;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Court\CourtController;
use App\Http\Controllers\Court\CourtScheduleRuleController;
use App\Http\Controllers\Facility\FacilityController;
use App\Http\Controllers\Facility\FacilityImageController;
use App\Http\Controllers\Facility\FacilityOperatingHoursController;
use App\Http\Controllers\Sport\SportController;
use Illuminate\Support\Facades\Route;

/*
| Access rules
| - Any signed-in user can read sports, facilities and their courts, images,
|   operating hours and schedule rules.
| - Role checks live here (`role:` middleware; admins always pass).
| - Ownership checks live in the policies (App\Policies), called from the
|   FormRequests and controllers.
*/

$admin = 'role:' . UserRole::Admin->value;
$facilityOwner = 'role:' . UserRole::FacilityOwner->value;

Route::prefix('auth')->controller(AuthController::class)->group(function () {
    Route::post('/register', 'register');
    Route::post('/login', 'login');
    Route::post('/facility-owner/login', 'facilityOwnerLogin');
});

Route::middleware('auth:sanctum')->group(function () use ($admin, $facilityOwner) {

    Route::prefix('auth')->controller(AuthController::class)->group(function () {
        Route::get('/me', 'me');
        Route::put('/profile', 'updateProfile');
        Route::put('/password', 'changePassword');
        Route::post('/logout', 'logout');
    });

    // Sports: read for everyone, write for admins
    Route::apiResource('sports', SportController::class)->only(['index', 'show']);
    Route::apiResource('sports', SportController::class)->except(['index', 'show'])->middleware($admin);

    // Facilities: create needs the facility-owner role, edits need ownership
    Route::post('facilities', [FacilityController::class, 'store'])->middleware($facilityOwner);
    Route::apiResource('facilities', FacilityController::class)->except(['store']);

    // Images (scoped: an image of another facility is a 404)
    Route::apiResource('facilities.images', FacilityImageController::class)->scoped();
    Route::post('facilities/{facility}/images/{image}/sort', [FacilityImageController::class, 'sort'])
        ->scopeBindings();

    // Operating hours: the whole week is read and saved at once
    Route::get('facilities/{facility}/operating-hours', [FacilityOperatingHoursController::class, 'index']);
    Route::post('facilities/{facility}/operating-hours', [FacilityOperatingHoursController::class, 'store']);

    // Courts: /facilities/{facility}/courts (index, store) and /courts/{court} (show, update, destroy)
    Route::apiResource('facilities.courts', CourtController::class)->shallow();

    // Court schedule rules
    Route::get('courts/{court}/schedule-rules', [CourtScheduleRuleController::class, 'index']);
    Route::post('courts/{court}/schedule-rules', [CourtScheduleRuleController::class, 'store']);
});
