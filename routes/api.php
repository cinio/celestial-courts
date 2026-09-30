<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Court\CourtController;
use App\Http\Controllers\Court\CourtScheduleRuleController;
use App\Http\Controllers\Facility\FacilityController;
use App\Http\Controllers\Facility\FacilityImageController;
use App\Http\Controllers\Facility\FacilityImageSortController;
use App\Http\Controllers\Facility\FacilityOperatingHoursController;
use App\Http\Controllers\Sport\SportController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/facility-owner/login', [AuthController::class, 'login']);
});

Route::middleware('auth:sanctum')->group(function () {

    Route::prefix('auth')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });

    Route::apiResource('sports', SportController::class);
    Route::apiResource('facilities', FacilityController::class);

    Route::prefix('facilities/{facility}/images')->controller(FacilityImageController::class)->group(function () {
        Route::post('/', 'store');
        Route::get('/', 'index');
        Route::get('/{id}', 'show');
        Route::delete('/{id}', 'destroy');
        Route::put('/{id}', 'update');
    });

    Route::prefix('facilities/{facility}/images/{id}/sort')->controller(FacilityImageSortController::class)->group(function () {
        Route::post('/', 'store');
    });

    Route::prefix('facilities/{facility}/operating-hours')->controller(FacilityOperatingHoursController::class)->group(function () {
        Route::post('/', 'store');
        Route::get('/', 'index');
        Route::get('/{id}', 'show');
        Route::delete('/{id}', 'destroy');
        Route::put('/{id}', 'update');
    });

    Route::apiResource('courts', CourtController::class);
    Route::apiResource('courts/schedule', CourtScheduleRuleController::class);
});
