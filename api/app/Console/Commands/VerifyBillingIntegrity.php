<?php

namespace App\Console\Commands;

use App\Domain\Billing\IntegrityHashChain;
use App\Models\Company;
use Illuminate\Console\Command;

final class VerifyBillingIntegrity extends Command
{
    protected $signature = 'billing:verify {--company= : Limit verification to a company UUID}';

    protected $description = 'Verify billing document integrity hash chains per tenant';

    public function handle(IntegrityHashChain $integrityHashChain): int
    {
        $companyId = $this->option('company');

        $query = Company::query()->orderBy('name');

        if (is_string($companyId) && $companyId !== '') {
            $query->whereKey($companyId);
        }

        $failures = 0;
        $checkedDocuments = 0;

        $query->each(function (Company $company) use ($integrityHashChain, &$failures, &$checkedDocuments): void {
            $result = $integrityHashChain->verifyCompany($company);
            $checkedDocuments += $result['checked'];

            if ($result['valid']) {
                $this->line("OK  {$company->name} ({$result['checked']} documents)");

                return;
            }

            $failures++;
            $this->error("FAIL {$company->name} — broken at {$result['broken_at']}");
        });

        $this->info("Verified {$checkedDocuments} finalized documents across tenants.");

        return $failures > 0 ? self::FAILURE : self::SUCCESS;
    }
}
