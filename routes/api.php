<?php

use App\Http\Controllers\FlightController;
use App\Http\Controllers\HealthController;
use App\Rules\ValidUuid;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

Route::get('/health', [HealthController::class, 'check'])
    ->name('health');

Route::middleware(['api.key', 'throttle:60,1', 'idempotency'])->group(function () {

    // Create a new flight
    Route::post('/flights', [FlightController::class, 'store'])
        ->name('flights.store');

    // Update an existing flight
    Route::match(['post', 'put'], '/flights/{flightId}', [FlightController::class, 'update'])
        ->where('flightId', ValidUuid::UUID_PATTERN)
        ->name('flights.update');

    // Retrieve a flight
    Route::get('/flights/{flightId}', [FlightController::class, 'show'])
        ->where('flightId', ValidUuid::UUID_PATTERN)
        ->name('flights.show');
});
