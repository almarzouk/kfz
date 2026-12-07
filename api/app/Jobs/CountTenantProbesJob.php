<?php

namespace App\Jobs;

use App\Models\TenantProbe;

class CountTenantProbesJob extends TenantJob
{
    public function __construct(
        string $companyId,
        public readonly string $resultKey,
    ) {
        parent::__construct($companyId);
    }

    public function handle(): void
    {
        cache()->put(
            $this->resultKey,
            TenantProbe::query()->count(),
            now()->addMinute(),
        );
    }
}
