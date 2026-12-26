<?php

use App\Http\Controllers\Portal\PortalAuthController;
use App\Http\Controllers\Portal\PortalBookingController;
use App\Http\Controllers\Portal\PortalConsentController;
use App\Http\Controllers\Portal\PortalDashboardController;
use App\Http\Controllers\Portal\PortalGdprController;
use App\Http\Controllers\Portal\PortalInvoiceController;
use App\Http\Controllers\Portal\PortalMediaController;
use App\Http\Controllers\Portal\PortalProfileController;
use App\Http\Controllers\Portal\PortalSubscriptionController;
use App\Http\Controllers\Portal\PortalVehicleController;
use App\Http\Controllers\Portal\PortalVisitController;
use App\Http\Controllers\SevenIoWebhookController;
use App\Http\Middleware\AllowPreTenantLookups;
use App\Http\Middleware\SetPortalContext;
use Illuminate\Support\Facades\Route;

Route::post('/webhooks/seven-io/sms', SevenIoWebhookController::class)->middleware(AllowPreTenantLookups::class);

Route::prefix('portal/auth')->middleware(AllowPreTenantLookups::class)->group(function (): void {
    Route::post('/magic-link', [PortalAuthController::class, 'requestMagicLink']);
    Route::post('/exchange', [PortalAuthController::class, 'exchange']);
});

Route::middleware(['auth:portal', SetPortalContext::class])->prefix('portal')->group(function (): void {
    Route::get('/session', [PortalAuthController::class, 'session']);
    Route::post('/auth/logout', [PortalAuthController::class, 'logout']);

    Route::get('/dashboard', PortalDashboardController::class);
    Route::get('/vehicles', [PortalVehicleController::class, 'index']);
    Route::get('/visits', PortalVisitController::class);
    Route::get('/vehicles/{vehicle}/timeline', [PortalVehicleController::class, 'timeline']);
    Route::get('/invoices', [PortalInvoiceController::class, 'index']);
    Route::get('/invoices/{billingDocument}/pdf', [PortalInvoiceController::class, 'pdf']);
    Route::get('/subscriptions', [PortalSubscriptionController::class, 'index']);
    Route::post('/subscriptions/{customerSubscription}/cancel', [PortalSubscriptionController::class, 'cancel']);
    Route::get('/profile', [PortalProfileController::class, 'show']);
    Route::patch('/profile', [PortalProfileController::class, 'update']);
    Route::get('/consents', [PortalConsentController::class, 'index']);
    Route::post('/consents', [PortalConsentController::class, 'store']);
    Route::get('/gdpr/export', [PortalGdprController::class, 'export']);
    Route::post('/gdpr/deletion-request', [PortalGdprController::class, 'requestDeletion']);
    Route::get('/media/{workOrderMedia}', [PortalMediaController::class, 'download']);

    Route::get('/booking/services', [PortalBookingController::class, 'services']);
    Route::get('/booking/slots', [PortalBookingController::class, 'slots']);
    Route::post('/booking', [PortalBookingController::class, 'store']);
    Route::post('/appointments/{appointment}/cancel', [PortalBookingController::class, 'cancel']);
    Route::patch('/appointments/{appointment}/reschedule', [PortalBookingController::class, 'reschedule']);
    Route::get('/appointments/{appointment}/ics', [PortalBookingController::class, 'ics']);
});
