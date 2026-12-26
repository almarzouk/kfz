<?php

namespace Tests\Tenancy;

final class RouteIsolationKit
{
    /** @return list<string> */
    public static function publicRoutePatterns(): array
    {
        return [
            'api/v1/health',
            'api/v1/auth/login',
            'api/v1/auth/demo-login',
            'api/v1/auth/signup',
            'api/v1/auth/bootstrap',
            'api/v1/auth/forgot-password',
            'api/v1/auth/reset-password',
            'api/v1/auth/invitation/{token}',
            'api/v1/auth/invitation/{token}/accept',
            'api/v1/_dev/validation-probe',
            'api/v1/_diagnostics/boom',
            'api/v1/kiosk/pair',
            'api/v1/billing-documents/{billingDocument}/download',
            'api/v1/public/quote-approvals/{token}',
            'api/v1/public/quote-approvals/{token}/media/{mediaId}',
            'api/v1/public/booking/{slug}',
            'api/v1/public/booking/{slug}/slots',
            'api/v1/portal/auth/magic-link',
            'api/v1/portal/auth/exchange',
            'api/v1/webhooks/seven-io/sms',
            'api/v1/stripe/webhook',
        ];
    }

    /** @return list<string> Routes authenticated via kiosk station token (tenant set by station). */
    public static function kioskScopedRoutePatterns(): array
    {
        return [
            'api/v1/kiosk/session',
            'api/v1/kiosk/identify',
            'api/v1/kiosk/actions',
            'api/v1/kiosk/events/sync',
        ];
    }

    /** @return list<string> Routes that only return the authenticated principal's data. */
    public static function selfScopedRoutePatterns(): array
    {
        return [
            'api/v1/me',
            'api/v1/onboarding',
            'api/v1/auth/logout',
            'api/v1/auth/session',
            'api/v1/portal/session',
            'api/v1/portal/auth/logout',
            'api/v1/portal/dashboard',
            'api/v1/portal/visits',
            'api/v1/portal/vehicles',
            'api/v1/portal/vehicles/{vehicle}/timeline',
            'api/v1/portal/invoices',
            'api/v1/portal/invoices/{billingDocument}/pdf',
            'api/v1/portal/subscriptions',
            'api/v1/portal/subscriptions/{customerSubscription}/cancel',
            'api/v1/portal/profile',
            'api/v1/portal/consents',
            'api/v1/portal/gdpr/export',
            'api/v1/portal/gdpr/deletion-request',
            'api/v1/portal/media/{workOrderMedia}',
            'api/v1/portal/booking/services',
            'api/v1/portal/booking/slots',
            'api/v1/portal/booking',
            'api/v1/portal/appointments/{appointment}/cancel',
            'api/v1/portal/appointments/{appointment}/reschedule',
            'api/v1/portal/appointments/{appointment}/ics',
        ];
    }

    /** @return list<string> Routes that require permission middleware but are still self-scoped. */
    public static function permissionScopedRoutePatterns(): array
    {
        return [
            'api/v1/_dev/customers-probe',
            'api/v1/customers',
            'api/v1/customers/duplicate-check',
            'api/v1/customers/merge',
            'api/v1/customers/{customer}/archive',
            'api/v1/customers/{customer}/consents',
            'api/v1/customers/{customer}/portal-invite',
            'api/v1/customers/{customer}/gdpr/export',
            'api/v1/customers/{customer}/gdpr/anonymize',
            'api/v1/customers/{customer}/timeline',
            'api/v1/imports',
            'api/v1/imports/{customerImport}/mapping',
            'api/v1/imports/{customerImport}/dry-run',
            'api/v1/imports/{customerImport}/commit',
            'api/v1/imports/{customerImport}/errors.csv',
            'api/v1/vehicles',
            'api/v1/vehicles/duplicate-check',
            'api/v1/kba-types/lookup',
            'api/v1/vehicles/{vehicle}/transfer',
            'api/v1/vehicles/{vehicle}/mileage',
            'api/v1/vehicles/{vehicle}/timeline',
            'api/v1/vehicles/{vehicle}/service-schedules',
            'api/v1/vehicles/{vehicle}/documents',
            'api/v1/vehicles/{vehicle}/documents/{vehicleDocument}/download',
            'api/v1/work-orders',
            'api/v1/work-orders/status-transitions',
            'api/v1/work-orders/{workOrder}/transition-status',
            'api/v1/work-orders/{workOrder}/completion-preview',
            'api/v1/work-orders/{workOrder}/approval-link',
            'api/v1/work-orders/{workOrder}/complete',
            'api/v1/work-orders/{workOrder}/items',
            'api/v1/work-orders/{workOrder}/items/reorder',
            'api/v1/work-orders/{workOrder}/tasks',
            'api/v1/work-orders/{workOrder}/tasks/{workOrderTask}/toggle-done',
            'api/v1/work-orders/{workOrder}/media',
            'api/v1/work-orders/{workOrder}/media/{workOrderMedia}/download',
            'api/v1/work-orders/{workOrder}/comments',
            'api/v1/resources',
            'api/v1/appointments',
            'api/v1/appointments/{appointment}/mark-no-show',
            'api/v1/appointments/{appointment}/link-work-order',
            'api/v1/bookable-services',
            'api/v1/bookable-services/{bookableService}',
            'api/v1/parts',
            'api/v1/parts/{part}',
            'api/v1/inventory/scan/{code}',
            'api/v1/inventory/goods-in',
            'api/v1/inventory/consume',
            'api/v1/inventory/purchase-suggestions',
            'api/v1/tire-storages',
            'api/v1/tire-storages/capacity',
            'api/v1/tire-storages/by-token/{token}',
            'api/v1/tire-storages/{tireStorage}',
            'api/v1/tire-storages/{tireStorage}/retrieve',
            'api/v1/subscription-products',
            'api/v1/customer-subscriptions',
            'api/v1/customer-subscriptions/sepa-export',
            'api/v1/customer-subscriptions/{customerSubscription}/cancel',
            'api/v1/customer-subscriptions/{customerSubscription}/redeem',
            'api/v1/inspection-reports',
            'api/v1/inspection-reports/{inspectionReport}/complete',
            'api/v1/inspection-reports/{inspectionReport}/pdf',
            'api/v1/employees',
            'api/v1/employees/{employeeProfile}/pin',
            'api/v1/employees/{employeeProfile}/badge.pdf',
            'api/v1/employees/{employeeProfile}/qualifications',
            'api/v1/employees/{employeeProfile}/qualifications/{qualification}',
            'api/v1/availabilities',
            'api/v1/availabilities/{availability}/approve',
            'api/v1/time-entries',
            'api/v1/time-entries/running',
            'api/v1/time-entries/timesheet',
            'api/v1/time-entries/export.csv',
            'api/v1/time-entries/clock-in',
            'api/v1/time-entries/clock-out',
            'api/v1/time-entries/work/start',
            'api/v1/time-entries/work/stop',
            'api/v1/time-entries/{timeEntry}/correct',
            'api/v1/kiosk/stations',
            'api/v1/kiosk/stations/{kioskStation}/revoke',
            'api/v1/billing-documents',
            'api/v1/billing-documents/from-work-order/{workOrder}',
            'api/v1/billing-documents/{billingDocument}',
            'api/v1/billing-documents/{billingDocument}/preview.html',
            'api/v1/billing-documents/{billingDocument}/preview.pdf',
            'api/v1/billing-documents/{billingDocument}/pdf',
            'api/v1/billing-documents/{billingDocument}/finalize',
            'api/v1/billing-documents/{billingDocument}/send',
            'api/v1/billing-documents/{billingDocument}/credit-note',
            'api/v1/billing-documents/{billingDocument}/xml',
            'api/v1/datev/export',
            'api/v1/datev/exports',
            'api/v1/settings/datev',
            'api/v1/settings/features',
            'api/v1/notifications',
            'api/v1/notifications/read-all',
            'api/v1/notifications/{notificationId}/read',
            'api/v1/plantafel',
            'api/v1/settings/gdpr/export',
            'api/v1/settings/gdpr/consent-audit',
            'api/v1/settings/gdpr/deletion-requests',
            'api/v1/settings/gdpr/deletion-requests/{id}/process',
            'api/v1/payments',
            'api/v1/billing-documents/{billingDocument}/payments',
            'api/v1/receivables/aging',
            'api/v1/billing-documents/{billingDocument}/dunning',
            'api/v1/service-item-mappings',
            'api/v1/dashboard',
            'api/v1/dashboard/series',
            'api/v1/automation/recipes',
            'api/v1/automation/policy',
            'api/v1/automation/recipes/{automationRule}',
            'api/v1/automation/ledger/filters',
            'api/v1/automation/ledger',
            'api/v1/automation/rules/catalog',
            'api/v1/automation/rules/dry-run',
            'api/v1/automation/rules',
            'api/v1/automation/rules/{automationRule}',
            'api/v1/automation/rules/{automationRule}/activate',
            'api/v1/automation/rules/{automationRule}/deactivate',
            'api/v1/automation/rules/{automationRule}/reset',
            'api/v1/automation/rules/{automationRule}/test-send',
            'api/v1/message-templates',
            'api/v1/message-templates/{messageTemplate}',
            'api/v1/platform/billing',
            'api/v1/platform/billing/checkout',
            'api/v1/platform/billing/portal',
            'api/v1/demo/sms/preview',
            'api/v1/demo/plans',
            'api/v1/demo/checkout',
        ];
    }

    /** @return list<array{pattern: string, method: string}> */
    public static function tenantIsolatedRouteProbes(): array
    {
        return [
            ['pattern' => 'api/v1/tenant-probes/{tenantProbe}', 'method' => 'GET'],
            ['pattern' => 'api/v1/customers/{customer}', 'method' => 'GET'],
            ['pattern' => 'api/v1/imports/{customerImport}', 'method' => 'GET'],
            ['pattern' => 'api/v1/vehicles/{vehicle}', 'method' => 'GET'],
            ['pattern' => 'api/v1/vehicles/{vehicle}/documents/{vehicleDocument}', 'method' => 'GET'],
            ['pattern' => 'api/v1/work-orders/{workOrder}', 'method' => 'GET'],
            ['pattern' => 'api/v1/work-orders/{workOrder}/items/{workOrderItem}', 'method' => 'PATCH'],
            ['pattern' => 'api/v1/work-orders/{workOrder}/tasks/{workOrderTask}', 'method' => 'PATCH'],
            ['pattern' => 'api/v1/work-orders/{workOrder}/media/{workOrderMedia}', 'method' => 'PATCH'],
            ['pattern' => 'api/v1/appointments/{appointment}', 'method' => 'GET'],
            ['pattern' => 'api/v1/appointments/{appointment}', 'method' => 'PATCH'],
            ['pattern' => 'api/v1/resources/{resource}', 'method' => 'PATCH'],
            ['pattern' => 'api/v1/inspection-reports/{inspectionReport}', 'method' => 'GET'],
            ['pattern' => 'api/v1/inspection-reports/{inspectionReport}', 'method' => 'PATCH'],
            ['pattern' => 'api/v1/employees/{employeeProfile}', 'method' => 'GET'],
            ['pattern' => 'api/v1/employees/{employeeProfile}', 'method' => 'PATCH'],
            ['pattern' => 'api/v1/availabilities/{availability}', 'method' => 'POST'],
            ['pattern' => 'api/v1/billing-documents/{billingDocument}', 'method' => 'GET'],
            ['pattern' => 'api/v1/automation/recipes/{automationRule}', 'method' => 'PATCH'],
            ['pattern' => 'api/v1/automation/rules/{automationRule}', 'method' => 'GET'],
            ['pattern' => 'api/v1/automation/rules/{automationRule}', 'method' => 'PUT'],
            ['pattern' => 'api/v1/message-templates/{messageTemplate}', 'method' => 'PATCH'],
        ];
    }

    /** @return list<string> Routes that must 404 when accessing another tenant's resource. */
    public static function tenantIsolatedRoutePatterns(): array
    {
        return array_map(
            static fn (array $probe): string => $probe['pattern'],
            self::tenantIsolatedRouteProbes(),
        );
    }

    public static function featureScopedRoutePatterns(): array
    {
        return [
            'api/v1/_dev/automation-probe',
            'api/v1/tire-storages',
            'api/v1/tire-storages/capacity',
            'api/v1/tire-storages/by-token/{token}',
            'api/v1/tire-storages/{tireStorage}',
            'api/v1/tire-storages/{tireStorage}/retrieve',
            'api/v1/subscription-products',
            'api/v1/customer-subscriptions',
            'api/v1/customer-subscriptions/sepa-export',
            'api/v1/customer-subscriptions/{customerSubscription}/cancel',
            'api/v1/customer-subscriptions/{customerSubscription}/redeem',
            'api/v1/plantafel',
        ];
    }

    /** @return list<string> */
    public static function classifiedRoutePatterns(): array
    {
        return array_values(array_unique(array_merge(
            self::publicRoutePatterns(),
            self::selfScopedRoutePatterns(),
            self::permissionScopedRoutePatterns(),
            self::kioskScopedRoutePatterns(),
            self::featureScopedRoutePatterns(),
            self::tenantIsolatedRoutePatterns(),
        )));
    }

    public static function matchesPattern(string $uri, string $pattern): bool
    {
        $patternParts = explode('/', $pattern);
        $uriParts = explode('/', $uri);

        if (count($patternParts) !== count($uriParts)) {
            return false;
        }

        foreach ($patternParts as $index => $part) {
            if (str_starts_with($part, '{') && str_ends_with($part, '}')) {
                continue;
            }

            if ($part !== $uriParts[$index]) {
                return false;
            }
        }

        return true;
    }

    /**
     * Platform-admin routes (auth:platform, cross-tenant by design through
     * PlatformQuery). tests/Feature/Admin/AdminRouteSweepTest.php proves every
     * one of them rejects workshop staff, portal accounts and guests.
     */
    public const PLATFORM_ADMIN_PREFIX = 'api/v1/admin/';

    public static function isClassified(string $uri): bool
    {
        if (str_starts_with($uri, self::PLATFORM_ADMIN_PREFIX)) {
            return true;
        }

        foreach (self::classifiedRoutePatterns() as $pattern) {
            if (self::matchesPattern($uri, $pattern)) {
                return true;
            }
        }

        return false;
    }
}
