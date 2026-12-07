<?php

namespace App\Domain\Platform\Gdpr;

use App\Models\Company;
use App\Models\Customer;
use App\Models\CustomerConsent;
use App\Models\Vehicle;
use App\Models\WorkOrder;
use RuntimeException;
use ZipArchive;

final class ExportTenantData
{
    /** @return array{zip_path: string, filename: string} */
    public function toZipPath(Company $company): array
    {
        $payload = $this->buildPayload($company);
        $directory = storage_path('app/exports/tenant');
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $filename = 'tenant-export-'.$company->id.'-'.now()->format('YmdHis').'.zip';
        $zipPath = $directory.'/'.$filename;
        $zip = new ZipArchive;

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Tenant-Export konnte nicht erstellt werden.');
        }

        $zip->addFromString('export.json', json_encode($payload, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $zip->addFromString('README.txt', "WerkstattOS Tenant Export\nCompany: {$company->name}\nExported: ".now()->toIso8601String());
        $zip->close();

        return ['zip_path' => $zipPath, 'filename' => $filename];
    }

    /** @return array<string, mixed> */
    private function buildPayload(Company $company): array
    {
        return [
            'exported_at' => now()->toIso8601String(),
            'company' => [
                'id' => $company->id,
                'name' => $company->name,
                'slug' => $company->slug,
            ],
            'counts' => [
                'customers' => Customer::query()->where('company_id', $company->id)->count(),
                'vehicles' => Vehicle::query()->where('company_id', $company->id)->count(),
                'work_orders' => WorkOrder::query()->where('company_id', $company->id)->count(),
                'consents' => CustomerConsent::query()->where('company_id', $company->id)->count(),
            ],
            'customers' => Customer::query()->where('company_id', $company->id)->limit(5000)->get()->map(fn (Customer $c): array => [
                'id' => $c->id,
                'email' => $c->email,
                'type' => $c->type,
                'created_at' => $c->created_at?->toIso8601String(),
            ]),
            'consents' => CustomerConsent::query()
                ->where('company_id', $company->id)
                ->orderByDesc('created_at')
                ->limit(10000)
                ->get()
                ->map(fn (CustomerConsent $consent): array => [
                    'customer_id' => $consent->customer_id,
                    'channel' => $consent->channel,
                    'granted' => $consent->granted,
                    'source' => $consent->source,
                    'created_at' => $consent->created_at?->toIso8601String(),
                ]),
        ];
    }
}
