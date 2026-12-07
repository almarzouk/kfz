<?php

use App\Exceptions\ProblemJsonRenderer;
use App\Http\Controllers\BillingDocumentController;
use App\Http\Controllers\PublicBookingController;
use App\Http\Controllers\PublicQuoteApprovalController;
use App\Http\Middleware\AddSentryContext;
use App\Http\Middleware\AllowPreTenantLookups;
use App\Http\Middleware\Authenticate as DemoAwareAuthenticate;
use App\Http\Middleware\EnsureFeatureEnabled;
use App\Http\Middleware\SetTenantContext;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;
use Sentry\Laravel\Integration;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: 'api/v1',
        then: function (): void {
            Route::prefix('api/v1/kiosk')
                ->group(base_path('routes/kiosk.php'));

            Route::get('/api/v1/billing-documents/{billingDocument}/download', [BillingDocumentController::class, 'signedDownload'])
                ->middleware(['signed', AllowPreTenantLookups::class])
                ->name('billing-documents.download');

            Route::middleware(AllowPreTenantLookups::class)->group(function (): void {
                Route::get('/api/v1/public/quote-approvals/{token}', [PublicQuoteApprovalController::class, 'show']);
                Route::post('/api/v1/public/quote-approvals/{token}', [PublicQuoteApprovalController::class, 'store']);
                Route::get('/api/v1/public/quote-approvals/{token}/media/{mediaId}', [PublicQuoteApprovalController::class, 'media']);

                Route::get('/api/v1/public/booking/{slug}', [PublicBookingController::class, 'show']);
                Route::get('/api/v1/public/booking/{slug}/slots', [PublicBookingController::class, 'slots']);
                Route::post('/api/v1/public/booking/{slug}', [PublicBookingController::class, 'store']);
            });

            Route::middleware('api')
                ->prefix('api/v1')
                ->group(base_path('routes/portal.php'));

            // Platform admin (apps/admin), separate `platform` guard.
            Route::middleware('api')
                ->prefix('api/v1/admin')
                ->group(base_path('routes/admin.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->statefulApi();
        $middleware->redirectGuestsTo(fn () => null);
        $middleware->alias([
            'auth' => DemoAwareAuthenticate::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'feature' => EnsureFeatureEnabled::class,
        ]);
        $middleware->prependToPriorityList(SubstituteBindings::class, SetTenantContext::class);
        $middleware->prependToPriorityList(SetTenantContext::class, Authenticate::class);
        $middleware->appendToPriorityList(SetTenantContext::class, AddSentryContext::class);
        $middleware->appendToGroup('api', AddSentryContext::class);
        $middleware->appendToGroup('web', AddSentryContext::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        Integration::handles($exceptions);
        $exceptions->render(function (Throwable $e, $request) {
            return app(ProblemJsonRenderer::class)->render($request, $e);
        });
    })->create();
