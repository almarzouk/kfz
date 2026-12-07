<?php

namespace Database\Seeders;

use App\Domain\Platform\Seeders\DemoTenant;
use App\Models\Company;
use App\Models\User;
use App\Support\Tenancy\CurrentTenant;
use Illuminate\Database\Seeder;

final class DemoTenantSeeder extends Seeder
{
    public function run(): void
    {
        $company = $this->resolveDemoCompany();

        if ($company === null) {
            return;
        }

        CurrentTenant::set($company->id, $company);
        CurrentTenant::applyDatabaseContext();

        try {
            app(DemoTenant::class)->seed($company);
        } finally {
            CurrentTenant::clearDatabaseContext();
            CurrentTenant::forget();
        }
    }

    private function resolveDemoCompany(): ?Company
    {
        $owner = User::withoutCompanyScope()
            ->where('email', 'demo@zunfta.de')
            ->first();

        if ($owner === null) {
            return null;
        }

        return Company::query()->find($owner->company_id);
    }
}
