<?php

namespace App\Domain\Automation\Listeners;

use App\Domain\Automation\Seeders\SeedStarterRecipes;
use App\Domain\Platform\Events\TenantProvisioned;
use App\Support\Tenancy\CurrentTenant;

final class SeedStarterRecipesOnTenantProvisioned
{
    public function __construct(private readonly SeedStarterRecipes $seeder) {}

    public function handle(TenantProvisioned $event): void
    {
        CurrentTenant::set($event->company->id, $event->company);
        CurrentTenant::applyDatabaseContext();

        try {
            $this->seeder->execute($event->company);
        } finally {
            CurrentTenant::clearDatabaseContext();
            CurrentTenant::forget();
        }
    }
}
