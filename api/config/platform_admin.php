<?php

/*
|--------------------------------------------------------------------------
| Platform admin accounts (apps/admin)
|--------------------------------------------------------------------------
|
| Created by `php artisan platform:create-admins`. Passwords are never
| hard-coded: when a password variable is empty, the command generates one
| and prints it once (on first creation only). Setting the variable and
| re-running the command changes the password.
|
*/

return [

    'admin' => [
        'email' => env('KFZ_PLATFORM_ADMIN_EMAIL'),
        'name' => env('KFZ_PLATFORM_ADMIN_NAME', 'Plattform-Admin'),
        'password' => env('KFZ_PLATFORM_ADMIN_PASSWORD'),
        'password_env' => 'KFZ_PLATFORM_ADMIN_PASSWORD',
    ],

    // Read-only showcase login: every non-GET admin request returns 403 demo_mode.
    'demo' => [
        'email' => 'demo-admin@kfz.example',
        'name' => 'Demo-Admin',
        'password' => env('KFZ_DEMO_ADMIN_PASSWORD'),
        'password_env' => 'KFZ_DEMO_ADMIN_PASSWORD',
    ],

    // Optional: a file the host's backup job touches (or writes an ISO-8601
    // timestamp into) after each successful backup, mounted read-only into the
    // API container. Without it the dashboard shows "not available".
    'backup_status_file' => env('KFZ_BACKUP_STATUS_FILE'),

    // Candidate tables for the demo SMS outbox viewer (first existing wins).
    'sms_outbox_tables' => ['demo_sms_outbox', 'demo_sms_messages', 'sms_outbox'],

];
