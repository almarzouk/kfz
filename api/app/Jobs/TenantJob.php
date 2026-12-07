<?php

namespace App\Jobs;

use App\Jobs\Middleware\ApplySentryJobContext;
use App\Jobs\Middleware\RestoreTenantContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

abstract class TenantJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $companyId) {}

    /** @return list<RestoreTenantContext|ApplySentryJobContext> */
    public function middleware(): array
    {
        return [new RestoreTenantContext, new ApplySentryJobContext];
    }
}
