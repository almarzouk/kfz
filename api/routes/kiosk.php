<?php

use App\Http\Controllers\KioskController;
use App\Http\Controllers\KioskStationController;
use App\Http\Middleware\AllowPreTenantLookups;
use App\Http\Middleware\AuthenticateKioskStation;
use App\Http\Middleware\EnsureTenantNotSuspended;
use App\Http\Middleware\SetTenantContext;
use Illuminate\Support\Facades\Route;

Route::post('/pair', [KioskController::class, 'pair'])->middleware(AllowPreTenantLookups::class);

Route::middleware([AllowPreTenantLookups::class, AuthenticateKioskStation::class])->group(function (): void {
    Route::get('/session', [KioskController::class, 'session']);
    Route::post('/identify', [KioskController::class, 'identify']);
    Route::post('/actions', [KioskController::class, 'action']);
    Route::post('/events/sync', [KioskController::class, 'sync']);
});

// Managed from the staff web app, so these need its session (the `api` group reads it).
Route::middleware(['api', 'auth:sanctum', SetTenantContext::class, EnsureTenantNotSuspended::class])->group(function (): void {
    Route::get('/stations', [KioskStationController::class, 'index']);
    Route::post('/stations', [KioskStationController::class, 'store']);
    Route::post('/stations/{kioskStation}/revoke', [KioskStationController::class, 'revoke']);
});
