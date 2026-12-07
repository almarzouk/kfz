<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('appointments:mark-missed')->daily();
Schedule::command('qualifications:check-expiry')->dailyAt('07:00');
Schedule::command('billing:verify')->dailyAt('02:30');
Schedule::command('invoices:mark-overdue')->hourly();
Schedule::command('schedules:recompute')->dailyAt('02:00');
Schedule::command('subscriptions:roll-periods')->dailyAt('02:15');
Schedule::command('billing:expire-trials')->dailyAt('03:00');
Schedule::call(function (): void {
    Cache::put(
        'ops:queue_heartbeat_at',
        now()->toIso8601String(),
        now()->addMinutes(5),
    );
})->everyMinute();
Schedule::command('automation:tick')->everyFifteenMinutes();
Schedule::command('audit:partition-maintain')->dailyAt('01:30');
Schedule::command('demo:reset --force')
    ->dailyAt('03:00')
    ->withoutOverlapping()
    ->when(fn (): bool => (bool) config('kfz_demo.reset_enabled') && (bool) config('kfz_demo.seed_enabled'));
