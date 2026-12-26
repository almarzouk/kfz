<?php

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\Auth\BootstrapController;
use App\Http\Controllers\Auth\DemoLoginController;
use App\Http\Controllers\Auth\InvitationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\Auth\SignupController;
use App\Http\Controllers\AutomationLedgerController;
use App\Http\Controllers\AutomationPolicyController;
use App\Http\Controllers\AutomationRecipeController;
use App\Http\Controllers\AutomationRuleController;
use App\Http\Controllers\AvailabilityController;
use App\Http\Controllers\BillingDocumentController;
use App\Http\Controllers\BookableServiceController;
use App\Http\Controllers\CustomerConsentController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerGdprController;
use App\Http\Controllers\CustomerImportController;
use App\Http\Controllers\CustomerPortalInviteController;
use App\Http\Controllers\CustomerSubscriptionController;
use App\Http\Controllers\CustomerTimelineController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DatevExportController;
use App\Http\Controllers\DatevSettingsController;
use App\Http\Controllers\Demo\DemoCheckoutController;
use App\Http\Controllers\Demo\DemoSmsController;
use App\Http\Controllers\DevAutomationProbeController;
use App\Http\Controllers\DevCustomersProbeController;
use App\Http\Controllers\DevValidationProbeController;
use App\Http\Controllers\EmployeeProfileController;
use App\Http\Controllers\EmployeeQualificationController;
use App\Http\Controllers\FeatureSettingsController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\InspectionReportController;
use App\Http\Controllers\InventoryOperationsController;
use App\Http\Controllers\KbaTypeController;
use App\Http\Controllers\MeController;
use App\Http\Controllers\MessageTemplateController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\PartController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PlantafelController;
use App\Http\Controllers\PlatformBillingController;
use App\Http\Controllers\ReceivablesController;
use App\Http\Controllers\ServiceItemMappingController;
use App\Http\Controllers\ServiceScheduleController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\SubscriptionProductController;
use App\Http\Controllers\TenantGdprController;
use App\Http\Controllers\TenantProbeController;
use App\Http\Controllers\TimeEntryController;
use App\Http\Controllers\TireStorageController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\VehicleDocumentController;
use App\Http\Controllers\VehicleTimelineController;
use App\Http\Controllers\WorkOrderApprovalLinkController;
use App\Http\Controllers\WorkOrderCommentController;
use App\Http\Controllers\WorkOrderCompletionController;
use App\Http\Controllers\WorkOrderController;
use App\Http\Controllers\WorkOrderItemController;
use App\Http\Controllers\WorkOrderMediaController;
use App\Http\Controllers\WorkOrderTaskController;
use App\Http\Controllers\WorkshopResourceController;
use App\Http\Middleware\AllowPreTenantLookups;
use App\Http\Middleware\EnsureDemoUser;
use App\Http\Middleware\EnsureTenantNotSuspended;
use App\Http\Middleware\SetTenantContext;
use Illuminate\Support\Facades\Route;

Route::get('/health', HealthController::class);

Route::middleware(['auth:sanctum', SetTenantContext::class, EnsureTenantNotSuspended::class])->group(function (): void {
    Route::get('/me', MeController::class);
    Route::get('/dashboard', [DashboardController::class, 'show']);
    Route::get('/dashboard/series', [DashboardController::class, 'series']);
    Route::get('/onboarding', [OnboardingController::class, 'show']);
    Route::patch('/onboarding', [OnboardingController::class, 'update']);

    Route::get('/customers/duplicate-check', [CustomerController::class, 'duplicateCheck']);
    Route::post('/customers/merge', [CustomerController::class, 'merge']);
    Route::apiResource('customers', CustomerController::class);
    Route::post('/customers/{customer}/archive', [CustomerController::class, 'archive']);
    Route::get('/customers/{customer}/consents', [CustomerConsentController::class, 'index']);
    Route::post('/customers/{customer}/consents', [CustomerConsentController::class, 'store']);
    Route::post('/customers/{customer}/portal-invite', [CustomerPortalInviteController::class, 'store']);
    Route::get('/customers/{customer}/gdpr/export', [CustomerGdprController::class, 'export']);
    Route::post('/customers/{customer}/gdpr/anonymize', [CustomerGdprController::class, 'anonymize']);
    Route::get('/customers/{customer}/timeline', [CustomerTimelineController::class, 'show']);

    Route::post('/imports', [CustomerImportController::class, 'store']);
    Route::get('/imports/{customerImport}', [CustomerImportController::class, 'show']);
    Route::patch('/imports/{customerImport}/mapping', [CustomerImportController::class, 'updateMapping']);
    Route::post('/imports/{customerImport}/dry-run', [CustomerImportController::class, 'dryRun']);
    Route::post('/imports/{customerImport}/commit', [CustomerImportController::class, 'commit']);
    Route::get('/imports/{customerImport}/errors.csv', [CustomerImportController::class, 'errors']);

    Route::get('/vehicles/duplicate-check', [VehicleController::class, 'duplicateCheck']);
    Route::get('/kba-types/lookup', [KbaTypeController::class, 'lookup']);
    Route::apiResource('vehicles', VehicleController::class);
    Route::post('/vehicles/{vehicle}/transfer', [VehicleController::class, 'transfer']);
    Route::post('/vehicles/{vehicle}/mileage', [VehicleController::class, 'storeMileage']);
    Route::get('/vehicles/{vehicle}/timeline', [VehicleTimelineController::class, 'show']);
    Route::get('/vehicles/{vehicle}/service-schedules', [ServiceScheduleController::class, 'index']);
    Route::get('/vehicles/{vehicle}/documents', [VehicleDocumentController::class, 'index']);
    Route::post('/vehicles/{vehicle}/documents', [VehicleDocumentController::class, 'store']);
    Route::get('/vehicles/{vehicle}/documents/{vehicleDocument}/download', [VehicleDocumentController::class, 'download']);

    Route::get('/work-orders/status-transitions', [WorkOrderItemController::class, 'statusTransitions']);
    Route::get('/work-orders', [WorkOrderController::class, 'index']);
    Route::post('/work-orders', [WorkOrderController::class, 'store']);
    Route::get('/work-orders/{workOrder}', [WorkOrderController::class, 'show']);
    Route::patch('/work-orders/{workOrder}', [WorkOrderController::class, 'update']);
    Route::post('/work-orders/{workOrder}/transition-status', [WorkOrderController::class, 'transitionStatus']);
    Route::get('/work-orders/{workOrder}/completion-preview', [WorkOrderCompletionController::class, 'preview']);
    Route::post('/work-orders/{workOrder}/approval-link', [WorkOrderApprovalLinkController::class, 'store']);
    Route::post('/work-orders/{workOrder}/complete', [WorkOrderCompletionController::class, 'complete']);
    Route::get('/work-orders/{workOrder}/items', [WorkOrderItemController::class, 'index']);
    Route::post('/work-orders/{workOrder}/items', [WorkOrderItemController::class, 'store']);
    Route::post('/work-orders/{workOrder}/items/reorder', [WorkOrderItemController::class, 'reorder']);
    Route::patch('/work-orders/{workOrder}/items/{workOrderItem}', [WorkOrderItemController::class, 'update']);
    Route::delete('/work-orders/{workOrder}/items/{workOrderItem}', [WorkOrderItemController::class, 'destroy']);

    Route::get('/work-orders/{workOrder}/tasks', [WorkOrderTaskController::class, 'index']);
    Route::post('/work-orders/{workOrder}/tasks', [WorkOrderTaskController::class, 'store']);
    Route::patch('/work-orders/{workOrder}/tasks/{workOrderTask}', [WorkOrderTaskController::class, 'update']);
    Route::post('/work-orders/{workOrder}/tasks/{workOrderTask}/toggle-done', [WorkOrderTaskController::class, 'toggleDone']);
    Route::delete('/work-orders/{workOrder}/tasks/{workOrderTask}', [WorkOrderTaskController::class, 'destroy']);

    Route::get('/work-orders/{workOrder}/media', [WorkOrderMediaController::class, 'index']);
    Route::post('/work-orders/{workOrder}/media', [WorkOrderMediaController::class, 'store']);
    Route::patch('/work-orders/{workOrder}/media/{workOrderMedia}', [WorkOrderMediaController::class, 'update']);
    Route::get('/work-orders/{workOrder}/media/{workOrderMedia}/download', [WorkOrderMediaController::class, 'download']);

    Route::get('/work-orders/{workOrder}/comments', [WorkOrderCommentController::class, 'index']);
    Route::post('/work-orders/{workOrder}/comments', [WorkOrderCommentController::class, 'store']);

    Route::get('/resources', [WorkshopResourceController::class, 'index']);
    Route::post('/resources', [WorkshopResourceController::class, 'store']);
    Route::patch('/resources/{resource}', [WorkshopResourceController::class, 'update']);

    Route::get('/appointments', [AppointmentController::class, 'index']);
    Route::post('/appointments', [AppointmentController::class, 'store']);
    Route::get('/appointments/{appointment}', [AppointmentController::class, 'show']);
    Route::patch('/appointments/{appointment}', [AppointmentController::class, 'update']);
    Route::post('/appointments/{appointment}/mark-no-show', [AppointmentController::class, 'markNoShow']);
    Route::post('/appointments/{appointment}/link-work-order', [AppointmentController::class, 'linkWorkOrder']);

    Route::get('/bookable-services', [BookableServiceController::class, 'index']);
    Route::post('/bookable-services', [BookableServiceController::class, 'store']);
    Route::patch('/bookable-services/{bookableService}', [BookableServiceController::class, 'update']);

    Route::get('/parts', [PartController::class, 'index']);
    Route::post('/parts', [PartController::class, 'store']);
    Route::get('/parts/{part}', [PartController::class, 'show']);
    Route::patch('/parts/{part}', [PartController::class, 'update']);
    Route::get('/inventory/scan/{code}', [InventoryOperationsController::class, 'scan']);
    Route::post('/inventory/goods-in', [InventoryOperationsController::class, 'goodsIn']);
    Route::post('/inventory/consume', [InventoryOperationsController::class, 'consume']);
    Route::get('/inventory/purchase-suggestions', [InventoryOperationsController::class, 'purchaseSuggestions']);

    Route::middleware('feature:tire_hotel')->group(function (): void {
        Route::get('/tire-storages/capacity', [TireStorageController::class, 'capacity']);
        Route::get('/tire-storages/by-token/{token}', [TireStorageController::class, 'byToken']);
        Route::get('/tire-storages', [TireStorageController::class, 'index']);
        Route::post('/tire-storages', [TireStorageController::class, 'store']);
        Route::get('/tire-storages/{tireStorage}', [TireStorageController::class, 'show']);
        Route::post('/tire-storages/{tireStorage}/retrieve', [TireStorageController::class, 'retrieve']);
    });

    Route::middleware('feature:subscriptions_module')->group(function (): void {
        Route::get('/subscription-products', [SubscriptionProductController::class, 'index']);
        Route::post('/subscription-products', [SubscriptionProductController::class, 'store']);
        Route::get('/customer-subscriptions/sepa-export', [CustomerSubscriptionController::class, 'sepaExport']);
        Route::get('/customer-subscriptions', [CustomerSubscriptionController::class, 'index']);
        Route::post('/customer-subscriptions', [CustomerSubscriptionController::class, 'store']);
        Route::post('/customer-subscriptions/{customerSubscription}/cancel', [CustomerSubscriptionController::class, 'cancel']);
        Route::post('/customer-subscriptions/{customerSubscription}/redeem', [CustomerSubscriptionController::class, 'redeem']);
    });

    Route::post('/inspection-reports', [InspectionReportController::class, 'store']);
    Route::get('/inspection-reports/{inspectionReport}', [InspectionReportController::class, 'show']);
    Route::patch('/inspection-reports/{inspectionReport}', [InspectionReportController::class, 'update']);
    Route::post('/inspection-reports/{inspectionReport}/complete', [InspectionReportController::class, 'complete']);
    Route::get('/inspection-reports/{inspectionReport}/pdf', [InspectionReportController::class, 'pdf']);

    Route::get('/employees', [EmployeeProfileController::class, 'index']);
    Route::post('/employees', [EmployeeProfileController::class, 'store']);
    Route::get('/employees/{employeeProfile}', [EmployeeProfileController::class, 'show']);
    Route::patch('/employees/{employeeProfile}', [EmployeeProfileController::class, 'update']);
    Route::post('/employees/{employeeProfile}/pin', [EmployeeProfileController::class, 'setPin']);
    Route::get('/employees/{employeeProfile}/badge.pdf', [EmployeeProfileController::class, 'badgePdf']);
    Route::post('/employees/{employeeProfile}/qualifications', [EmployeeQualificationController::class, 'store']);
    Route::patch('/employees/{employeeProfile}/qualifications/{qualification}', [EmployeeQualificationController::class, 'update']);
    Route::delete('/employees/{employeeProfile}/qualifications/{qualification}', [EmployeeQualificationController::class, 'destroy']);

    Route::get('/availabilities', [AvailabilityController::class, 'index']);
    Route::post('/availabilities', [AvailabilityController::class, 'store']);
    Route::post('/availabilities/{availability}/approve', [AvailabilityController::class, 'approve']);

    Route::get('/time-entries', [TimeEntryController::class, 'index']);
    Route::get('/time-entries/running', [TimeEntryController::class, 'running']);
    Route::get('/time-entries/timesheet', [TimeEntryController::class, 'timesheet']);
    Route::get('/time-entries/export.csv', [TimeEntryController::class, 'exportCsv']);
    Route::post('/time-entries/clock-in', [TimeEntryController::class, 'clockIn']);
    Route::post('/time-entries/clock-out', [TimeEntryController::class, 'clockOut']);
    Route::post('/time-entries/work/start', [TimeEntryController::class, 'startWork']);
    Route::post('/time-entries/work/stop', [TimeEntryController::class, 'stopWork']);
    Route::post('/time-entries/{timeEntry}/correct', [TimeEntryController::class, 'correct']);

    Route::get('/billing-documents', [BillingDocumentController::class, 'index']);
    Route::get('/billing-documents/{billingDocument}', [BillingDocumentController::class, 'show']);
    Route::patch('/billing-documents/{billingDocument}', [BillingDocumentController::class, 'update']);
    Route::post('/billing-documents/from-work-order/{workOrder}', [BillingDocumentController::class, 'fromWorkOrder']);
    Route::get('/billing-documents/{billingDocument}/preview.html', [BillingDocumentController::class, 'previewHtml']);
    Route::get('/billing-documents/{billingDocument}/preview.pdf', [BillingDocumentController::class, 'previewPdf']);
    Route::get('/billing-documents/{billingDocument}/pdf', [BillingDocumentController::class, 'pdf']);
    Route::post('/billing-documents/{billingDocument}/finalize', [BillingDocumentController::class, 'finalize']);
    Route::post('/billing-documents/{billingDocument}/send', [BillingDocumentController::class, 'send']);
    Route::post('/billing-documents/{billingDocument}/credit-note', [BillingDocumentController::class, 'creditNote']);
    Route::get('/billing-documents/{billingDocument}/xml', [BillingDocumentController::class, 'xml']);

    Route::get('/datev/export', [DatevExportController::class, 'export']);
    Route::get('/datev/exports', [DatevExportController::class, 'show']);
    Route::get('/settings/datev', [DatevSettingsController::class, 'show']);
    Route::patch('/settings/datev', [DatevSettingsController::class, 'update']);
    Route::get('/settings/features', [FeatureSettingsController::class, 'index']);
    Route::patch('/settings/features', [FeatureSettingsController::class, 'update']);

    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);
    Route::post('/notifications/{notificationId}/read', [NotificationController::class, 'markRead']);

    Route::middleware('feature:plantafel')->group(function (): void {
        Route::get('/plantafel', [PlantafelController::class, 'show']);
    });

    Route::post('/settings/gdpr/export', [TenantGdprController::class, 'export']);
    Route::get('/settings/gdpr/consent-audit', [TenantGdprController::class, 'consentAudit']);
    Route::get('/settings/gdpr/deletion-requests', [TenantGdprController::class, 'deletionRequests']);
    Route::post('/settings/gdpr/deletion-requests/{id}/process', [TenantGdprController::class, 'processDeletion']);

    Route::get('/payments', [PaymentController::class, 'index']);
    Route::post('/billing-documents/{billingDocument}/payments', [PaymentController::class, 'store']);
    Route::get('/receivables/aging', [ReceivablesController::class, 'aging']);
    Route::post('/billing-documents/{billingDocument}/dunning', [ReceivablesController::class, 'dunning']);

    Route::get('/service-item-mappings', [ServiceItemMappingController::class, 'show']);
    Route::patch('/service-item-mappings', [ServiceItemMappingController::class, 'update']);

    Route::get('/platform/billing', [PlatformBillingController::class, 'show'])
        ->middleware('permission:billing_saas.manage');
    Route::post('/platform/billing/checkout', [PlatformBillingController::class, 'checkout'])
        ->middleware('permission:billing_saas.manage');
    Route::post('/platform/billing/portal', [PlatformBillingController::class, 'portal'])
        ->middleware('permission:billing_saas.manage');

    Route::get('/automation/recipes', [AutomationRecipeController::class, 'index']);
    Route::get('/automation/policy', [AutomationPolicyController::class, 'show']);
    Route::patch('/automation/policy', [AutomationPolicyController::class, 'update']);
    Route::patch('/automation/recipes/{automationRule}', [AutomationRecipeController::class, 'update']);
    Route::get('/automation/ledger/filters', [AutomationLedgerController::class, 'filters']);
    Route::get('/automation/ledger', [AutomationLedgerController::class, 'index']);
    Route::get('/automation/rules/catalog', [AutomationRuleController::class, 'catalog'])
        ->middleware('feature:automation_builder');
    Route::post('/automation/rules/dry-run', [AutomationRuleController::class, 'dryRun'])
        ->middleware('feature:automation_builder');
    Route::get('/automation/rules', [AutomationRuleController::class, 'index'])
        ->middleware('feature:automation_builder');
    Route::post('/automation/rules', [AutomationRuleController::class, 'store'])
        ->middleware('feature:automation_builder');
    Route::get('/automation/rules/{automationRule}', [AutomationRuleController::class, 'show'])
        ->middleware('feature:automation_builder');
    Route::put('/automation/rules/{automationRule}', [AutomationRuleController::class, 'update'])
        ->middleware('feature:automation_builder');
    Route::post('/automation/rules/{automationRule}/activate', [AutomationRuleController::class, 'activate'])
        ->middleware('feature:automation_builder');
    Route::post('/automation/rules/{automationRule}/deactivate', [AutomationRuleController::class, 'deactivate'])
        ->middleware('feature:automation_builder');
    Route::post('/automation/rules/{automationRule}/test-send', [AutomationRuleController::class, 'testSend'])
        ->middleware('feature:automation_builder');
    Route::post('/automation/rules/{automationRule}/reset', [AutomationRuleController::class, 'reset'])
        ->middleware('feature:automation_builder');
    Route::get('/message-templates', [MessageTemplateController::class, 'index']);
    Route::patch('/message-templates/{messageTemplate}', [MessageTemplateController::class, 'update']);

    // Demo login only: simulated SMS + checkout. Allowlisted for demo users in
    // kfz_demo.demo_preview_routes; EnsureDemoUser answers 403 for everyone else.
    Route::prefix('demo')->middleware(EnsureDemoUser::class)->group(function (): void {
        Route::post('/sms/preview', [DemoSmsController::class, 'preview']);
        Route::get('/plans', [DemoCheckoutController::class, 'plans']);
        Route::post('/checkout', [DemoCheckoutController::class, 'checkout']);
    });

    if (app()->environment(['local', 'testing'])) {
        Route::get('/tenant-probes/{tenantProbe}', [TenantProbeController::class, 'show']);
        Route::get('/_dev/customers-probe', DevCustomersProbeController::class)
            ->middleware('permission:customers.view');
        Route::get('/_dev/automation-probe', DevAutomationProbeController::class)
            ->middleware('feature:automation_builder');
    }
});

Route::post('/stripe/webhook', StripeWebhookController::class)->middleware(AllowPreTenantLookups::class);

Route::prefix('auth')->group(function (): void {
    Route::get('/bootstrap', BootstrapController::class)->middleware(SetTenantContext::class);
    Route::get('/session', SessionController::class)->middleware('auth:sanctum');

    Route::middleware(AllowPreTenantLookups::class)->group(function (): void {
        Route::post('/signup', [SignupController::class, 'store'])->middleware('throttle:5,1');
        Route::post('/login', [LoginController::class, 'store'])
            ->middleware(app()->environment(['local', 'testing']) ? [] : 'throttle:10,1');

        Route::get('/demo-login', [DemoLoginController::class, 'show']);
        Route::post('/demo-login', [DemoLoginController::class, 'store'])->middleware('throttle:10,1');

        Route::post('/forgot-password', [PasswordResetController::class, 'forgot'])
            ->middleware('throttle:5,1');
        Route::post('/reset-password', [PasswordResetController::class, 'reset']);

        Route::get('/invitation/{token}', [InvitationController::class, 'show']);
        Route::post('/invitation/{token}/accept', [InvitationController::class, 'accept']);
    });
});

if (app()->environment('local', 'testing')) {
    Route::post('/_dev/validation-probe', DevValidationProbeController::class);
}

if (app()->environment(['local', 'testing', 'staging'])) {
    Route::get('/_diagnostics/boom', function () {
        throw new RuntimeException('Sentry diagnostic probe — intentional');
    });
}

if (app()->environment('staging')) {
    Route::get('/_ops/sentry-test', function () {
        throw new RuntimeException('Sentry staging probe — intentional');
    })->middleware('auth:sanctum');
}
