<?php

use App\Enums\UserRole;
use App\Http\Controllers\Amenity\AmenityController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Booking\AvailabilityController;
use App\Http\Controllers\Booking\BookingController;
use App\Http\Controllers\Booking\BookingSeriesController;
use App\Http\Controllers\Booking\FacilityBookingController;
use App\Http\Controllers\Booking\ManagedBookingController;
use App\Http\Controllers\Court\CourtBlockController;
use App\Http\Controllers\Court\CourtController;
use App\Http\Controllers\Court\CourtImageController;
use App\Http\Controllers\Court\CourtPricingRuleController;
use App\Http\Controllers\Court\CourtScheduleRuleController;
use App\Http\Controllers\Facility\CancellationPolicyController;
use App\Http\Controllers\Facility\FacilityAmenityController;
use App\Http\Controllers\Facility\FacilityActivityController;
use App\Http\Controllers\Facility\FacilityBlockController;
use App\Http\Controllers\Facility\FacilityCustomerController;
use App\Http\Controllers\Facility\FacilityReportController;
use App\Http\Controllers\Facility\FacilityController;
use App\Http\Controllers\Geocoding\GeocodingController;
use App\Http\Controllers\Payment\PaymentController;
use App\Http\Controllers\Payment\PayMongoWebhookController;
use App\Http\Controllers\Facility\FacilityImageController;
use App\Http\Controllers\Facility\FacilityOperatingHoursController;
use App\Http\Controllers\Facility\FacilityStaffController;
use App\Http\Controllers\Sport\SportController;
use Illuminate\Support\Facades\Route;

/*
| Access rules
| - Any signed-in user can read sports, amenities, facilities and their
|   courts, images (a facility gallery, one photo per court), operating
|   hours, schedule rules, pricing rules and cancellation policies, and
|   check availability. Court blocks, staff and
|   facility booking lists are for managers only.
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

// PayMongo's webhook: signed by PayMongo, no sign-in.
Route::post('webhooks/paymongo', PayMongoWebhookController::class)->middleware('throttle:120,1');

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
    Route::get('facilities/cities', [FacilityController::class, 'cities']);
    Route::get('geocode', [GeocodingController::class, 'search'])->middleware('throttle:30,1');
    Route::post('facilities', [FacilityController::class, 'store'])->middleware($facilityOwner);
    Route::apiResource('facilities', FacilityController::class)->except(['store']);

    // Amenities: admin-managed catalogue; owners choose theirs per facility
    Route::apiResource('amenities', AmenityController::class)->only(['index', 'show']);
    Route::apiResource('amenities', AmenityController::class)->except(['index', 'show'])->middleware($admin);
    Route::get('facilities/{facility}/amenities', [FacilityAmenityController::class, 'index']);
    Route::put('facilities/{facility}/amenities', [FacilityAmenityController::class, 'update']);

    // Images (scoped: an image of another facility is a 404)
    Route::apiResource('facilities.images', FacilityImageController::class)->scoped();
    Route::post('facilities/{facility}/images/{image}/sort', [FacilityImageController::class, 'sort'])
        ->scopeBindings();

    // Operating hours: save the whole week at once, or change one day
    Route::get('facilities/{facility}/operating-hours', [FacilityOperatingHoursController::class, 'index']);
    Route::post('facilities/{facility}/operating-hours', [FacilityOperatingHoursController::class, 'store']);
    Route::apiResource('facilities.operating-hours', FacilityOperatingHoursController::class)
        ->only(['show', 'update', 'destroy'])
        ->scoped();

    // Cancellation policies
    Route::apiResource('facilities.cancellation-policies', CancellationPolicyController::class)->scoped();

    // Staff
    Route::get('staff-permissions', [FacilityStaffController::class, 'permissions']);
    Route::put('facilities/{facility}/staff/{staff}/password', [FacilityStaffController::class, 'resetPassword'])->scopeBindings();
    Route::apiResource('facilities.staff', FacilityStaffController::class)->scoped();

    // Courts: /facilities/{facility}/courts (index, store) and /courts/{court} (show, update, destroy)
    Route::apiResource('facilities.courts', CourtController::class)->shallow();
    Route::post('courts/{court}/image', [CourtImageController::class, 'store']);
    Route::delete('courts/{court}/image', [CourtImageController::class, 'destroy']);

    // Court schedule rules: save several days at once, or change one rule
    Route::get('courts/{court}/schedule-rules', [CourtScheduleRuleController::class, 'index']);
    Route::post('courts/{court}/schedule-rules', [CourtScheduleRuleController::class, 'store']);
    Route::apiResource('courts.schedule-rules', CourtScheduleRuleController::class)
        ->only(['show', 'update', 'destroy'])
        ->scoped();

    // Court blocks and pricing rules
    Route::apiResource('courts.blocks', CourtBlockController::class)->scoped();
    Route::get('facilities/{facility}/blocks', [FacilityBlockController::class, 'index']);
    Route::post('facilities/{facility}/blocks', [FacilityBlockController::class, 'store']);
    Route::delete('facilities/{facility}/blocks/{block}', [FacilityBlockController::class, 'destroy']);
    Route::apiResource('courts.pricing-rules', CourtPricingRuleController::class)->scoped();

    // Availability (facility-local wall-clock slots for one date)
    Route::get('courts/{court}/availability', [AvailabilityController::class, 'court']);
    Route::get('facilities/{facility}/availability', [AvailabilityController::class, 'facility']);

    // Bookings: customers hold, confirm and cancel their own; staff check in
    Route::controller(BookingController::class)->prefix('bookings')->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::get('/{booking}', 'show');
        Route::post('/{booking}/confirm', 'confirm');
        Route::post('/{booking}/cancel', 'cancel');
        Route::post('/{booking}/check-in', 'checkIn');
        Route::post('/{booking}/no-show', 'noShow');
    });
    // Weekly bookings: each week is a booking; preview first, cancel the rest at once
    // Online payments (customer).
    Route::post('bookings/{booking}/pay', [PaymentController::class, 'payBooking']);
    Route::post('booking-series/{series}/pay', [PaymentController::class, 'paySeries']);
    Route::get('payments/{payment}', [PaymentController::class, 'show']);
    Route::post('payments/{payment}/refresh', [PaymentController::class, 'refresh']);

    Route::controller(BookingSeriesController::class)->prefix('booking-series')->group(function () {
        Route::get('/', 'index');
        Route::post('/preview', 'preview');
        Route::post('/', 'store');
        Route::get('/{series}', 'show');
        Route::post('/{series}/cancel', 'cancel');
    });
    Route::get('facilities/{facility}/bookings', [FacilityBookingController::class, 'index']);
    // Owners' and staff's Bookings tab: customers' bookings at all the facilities they run
    Route::get('managed-bookings', [ManagedBookingController::class, 'index'])
        ->middleware('role:' . UserRole::FacilityOwner->value . ',' . UserRole::FacilityStaff->value);
    Route::get('facilities/{facility}/customers', [FacilityCustomerController::class, 'index']);
    Route::get('facilities/{facility}/reports', [FacilityReportController::class, 'show']);
    Route::get('facilities/{facility}/activity', [FacilityActivityController::class, 'index']);
    Route::post('facilities/{facility}/bookings', [FacilityBookingController::class, 'store']);
});
