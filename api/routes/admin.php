<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\OverviewController;
use App\Http\Controllers\Admin\PlanController;
use App\Http\Controllers\Admin\SmsOutboxController;
use App\Http\Controllers\Admin\SystemHealthController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WorkshopController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Platform admin API — prefix /api/v1/admin (apps/admin)
|--------------------------------------------------------------------------
|
| Not to be confused with /api/v1/platform/billing (a workshop's own SaaS
| billing). Everything except login requires the separate `platform` guard;
| workshop staff (web/sanctum) and portal accounts are rejected with 401.
| Cross-tenant data access goes through App\Support\Platform\PlatformQuery.
|
*/

Route::post('/auth/login', [AdminAuthController::class, 'login'])->middleware('throttle:10,1');
Route::get('/auth/demo-login', [AdminAuthController::class, 'demoStatus']);
Route::post('/auth/demo-login', [AdminAuthController::class, 'demoLogin'])->middleware('throttle:10,1');

Route::middleware('auth:platform')->group(function (): void {
    Route::post('/auth/logout', [AdminAuthController::class, 'logout']);
    Route::get('/auth/me', [AdminAuthController::class, 'me']);

    Route::get('/overview', OverviewController::class);

    Route::get('/workshops', [WorkshopController::class, 'index']);
    Route::get('/workshops/{company}', [WorkshopController::class, 'show'])->whereUuid('company');
    Route::post('/workshops/{company}/suspend', [WorkshopController::class, 'suspend'])->whereUuid('company');
    Route::post('/workshops/{company}/reactivate', [WorkshopController::class, 'reactivate'])->whereUuid('company');
    Route::patch('/workshops/{company}/plan', [WorkshopController::class, 'changePlan'])->whereUuid('company');
    Route::patch('/workshops/{company}/features/{feature}', [WorkshopController::class, 'setFeature'])
        ->whereUuid('company')
        ->where('feature', '[a-z0-9_]+');

    Route::get('/users', [UserController::class, 'index']);
    Route::post('/users/{user}/lock', [UserController::class, 'lock'])->whereUuid('user');
    Route::post('/users/{user}/unlock', [UserController::class, 'unlock'])->whereUuid('user');

    Route::get('/plans', [PlanController::class, 'index']);
    Route::get('/subscriptions', [PlanController::class, 'subscriptions']);

    Route::get('/audit-logs', [AuditLogController::class, 'index']);
    Route::get('/audit-logs/filters', [AuditLogController::class, 'filters']);

    Route::get('/system-health', SystemHealthController::class);
    Route::get('/sms-outbox', [SmsOutboxController::class, 'index']);
});
