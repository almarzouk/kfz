<?php

namespace Tests\Support\Observability;

use App\Jobs\TenantJob;

final class FailingTenantJob extends TenantJob
{
    public function handle(): void
    {
        throw new \RuntimeException('job boom');
    }
}
