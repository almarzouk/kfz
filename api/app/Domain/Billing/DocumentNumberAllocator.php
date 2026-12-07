<?php

namespace App\Domain\Billing;

use App\Domain\Billing\States\BillingDocumentType;
use App\Models\Company;
use Illuminate\Support\Facades\DB;

final class DocumentNumberAllocator
{
    public function next(Company $company, BillingDocumentType $type, ?int $year = null): string
    {
        $year ??= (int) now()->format('Y');
        $counterType = $type->counterType();
        $settings = is_array($company->settings) ? $company->settings : [];
        $prefixKey = $type->settingsPrefixKey();
        $prefix = is_string($settings[$prefixKey] ?? null)
            ? $settings[$prefixKey]
            : $type->defaultPrefix();

        $sequence = DB::transaction(function () use ($company, $counterType, $year): int {
            $row = DB::table('document_counters')
                ->where('company_id', $company->id)
                ->where('type', $counterType)
                ->where('year', $year)
                ->lockForUpdate()
                ->first();

            if ($row === null) {
                DB::table('document_counters')->insert([
                    'company_id' => $company->id,
                    'type' => $counterType,
                    'year' => $year,
                    'counter' => 0,
                ]);

                $row = DB::table('document_counters')
                    ->where('company_id', $company->id)
                    ->where('type', $counterType)
                    ->where('year', $year)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            $next = ((int) $row->counter) + 1;

            DB::table('document_counters')
                ->where('company_id', $company->id)
                ->where('type', $counterType)
                ->where('year', $year)
                ->update(['counter' => $next]);

            return $next;
        });

        return sprintf('%s-%d-%05d', $prefix, $year, $sequence);
    }
}
