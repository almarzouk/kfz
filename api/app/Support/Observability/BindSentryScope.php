<?php

namespace App\Support\Observability;

use Illuminate\Console\Events\CommandStarting;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Event;

final class BindSentryScope
{
    public static function register(): void
    {
        Event::listen(JobProcessing::class, function (JobProcessing $event): void {
            DegradedPath::resetCycle();
            SentryContext::pushScope();
            SentryContext::applyForJob($event->job->resolveName());
        });

        Event::listen([JobProcessed::class, JobFailed::class], function (): void {
            SentryContext::popScope();
        });

        Event::listen(CommandStarting::class, function (CommandStarting $event): void {
            DegradedPath::resetCycle();
            SentryContext::applyForCommand($event->command);
        });
    }
}
