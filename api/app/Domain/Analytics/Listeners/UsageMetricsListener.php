<?php

namespace App\Domain\Analytics\Listeners;

use App\Domain\Analytics\UsageMetricRecorder;
use App\Domain\Platform\Events\TenantProvisioned;

final class UsageMetricsListener
{
    public function __construct(private UsageMetricRecorder $recorder) {}

    public function handle(TenantProvisioned $event): void
    {
        $this->recorder->increment($event->company, 'active_users', 1);
    }
}
