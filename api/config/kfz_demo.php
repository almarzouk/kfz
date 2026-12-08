<?php

/*
|--------------------------------------------------------------------------
| Demo workshop + read-only demo login
|--------------------------------------------------------------------------
|
| Seeding is opt-in: nothing runs unless KFZ_DEMO_SEED_ENABLED=true.
| Passwords are never hard-coded. When a password variable is empty, the
| seeder generates one with Str::password() and prints it once (on first
| creation of that account); later runs leave existing passwords untouched.
|
*/

return [

    'seed_enabled' => (bool) env('KFZ_DEMO_SEED_ENABLED', false),

    // Nightly `demo:reset` (dailyAt 03:00) — only scheduled when true.
    'reset_enabled' => (bool) env('KFZ_DEMO_RESET_ENABLED', false),

    // Render invoice/quote PDFs through Gotenberg while seeding. Off by default:
    // the demo stores a small placeholder PDF per document (previews still use
    // Gotenberg live), which keeps the nightly reset cheap on small servers.
    'render_pdfs' => (bool) env('KFZ_DEMO_RENDER_PDFS', false),

    'company' => [
        'name' => env('KFZ_DEMO_COMPANY_NAME', 'Kfz-Meisterbetrieb Brandt & Söhne'),
        'legal_name' => env('KFZ_DEMO_COMPANY_LEGAL_NAME', 'Kfz-Meisterbetrieb Brandt & Söhne GmbH'),
        'email' => 'werkstatt@example.de',
        'phone' => '+49 5931 409870',
        'address' => [
            'street' => 'Industriestraße 14',
            'postal_code' => '49716',
            'city' => 'Meppen',
        ],
        'plan' => 'enterprise',
    ],

    'customers' => (int) env('KFZ_DEMO_CUSTOMERS', 100),

    // Deterministic data: the same seed produces the same customers every reset.
    'random_seed' => (int) env('KFZ_DEMO_RANDOM_SEED', 20260101),

    'months' => 24,

    /*
     * Staff accounts — one per default tenant role. The password for each
     * account comes from the named environment variable.
     */
    'accounts' => [
        'owner' => [
            'email' => 'inhaber.demo@example.de',
            'name' => 'Michael Brandt',
            'password' => env('KFZ_SEED_OWNER_PASSWORD'),
            'password_env' => 'KFZ_SEED_OWNER_PASSWORD',
        ],
        'manager' => [
            'email' => 'werkstattleitung.demo@example.de',
            'name' => 'Sabine Krüger',
            'password' => env('KFZ_SEED_MANAGER_PASSWORD'),
            'password_env' => 'KFZ_SEED_MANAGER_PASSWORD',
        ],
        'service_advisor' => [
            'email' => 'serviceberater.demo@example.de',
            'name' => 'Jan Hollmann',
            'password' => env('KFZ_SEED_SERVICE_ADVISOR_PASSWORD'),
            'password_env' => 'KFZ_SEED_SERVICE_ADVISOR_PASSWORD',
        ],
        'mechanic' => [
            'email' => 'mechaniker.demo@example.de',
            'name' => 'Dennis Wolters',
            'password' => env('KFZ_SEED_MECHANIC_PASSWORD'),
            'password_env' => 'KFZ_SEED_MECHANIC_PASSWORD',
        ],
        'office' => [
            'email' => 'buero.demo@example.de',
            'name' => 'Petra Lammers',
            'password' => env('KFZ_SEED_OFFICE_PASSWORD'),
            'password_env' => 'KFZ_SEED_OFFICE_PASSWORD',
        ],
    ],

    /*
     * Read-only showcase login. Gets the owner role (sees everything) but every
     * write is rejected by the demo guard (see App\Support\Demo\DemoMode).
     */
    'readonly' => [
        'email' => env('DEMO_READONLY_EMAIL', 'demo@kfz.example'),
        'name' => 'Demo-Zugang',
        'role' => 'owner',
        'password' => env('DEMO_READONLY_PASSWORD'),
        'password_env' => 'DEMO_READONLY_PASSWORD',
    ],

    /*
     * One-click demo login on the login pages (POST /api/v1/auth/demo-login and
     * POST /api/v1/admin/auth/demo-login). Signs visitors in as the read-only
     * demo accounts above without a password. Only for the public showcase.
     */
    'one_click_login' => (bool) env('KFZ_DEMO_LOGIN_ENABLED', false),

    // Customer-portal account (magic-link login, no password).
    'portal' => [
        'email' => 'kundenportal.demo@example.com',
    ],

    /*
     * GET endpoints that still have side effects (persisting state, bulk
     * personal-data exports, payment-provider calls). Blocked for demo users
     * in addition to every non-safe HTTP method. Matched against route URIs.
     */
    'blocked_get_routes' => [
        'api/v1/datev/export',
        'api/v1/customers/{customer}/gdpr/export',
        'api/v1/customer-subscriptions/sepa-export',
        'api/v1/platform/billing',
    ],

    // Routes a demo user may still call with a non-safe method.
    'allowed_write_routes' => [
        'api/v1/auth/logout',
        'api/v1/auth/login',
        'api/v1/admin/auth/logout',
        'api/v1/admin/auth/login',
    ],

    /*
     * Demo-only preview endpoints: the single, explicit exception to the
     * read-only guard. They render an SMS / simulate a checkout without
     * contacting a provider or persisting anything, and EnsureDemoUser
     * answers 403 for every non-demo user.
     */
    'demo_preview_routes' => [
        'api/v1/demo/sms/preview',
        'api/v1/demo/checkout',
    ],

];
