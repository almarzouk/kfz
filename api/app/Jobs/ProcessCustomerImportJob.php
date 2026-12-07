<?php

namespace App\Jobs;

use App\Domain\Crm\Imports\CustomerImportProcessor;
use App\Models\CustomerImport;
use Throwable;

class ProcessCustomerImportJob extends TenantJob
{
    public function __construct(
        string $companyId,
        public readonly string $importId,
        public readonly bool $commit,
    ) {
        parent::__construct($companyId);
    }

    public function handle(CustomerImportProcessor $processor): void
    {
        $import = CustomerImport::query()->findOrFail($this->importId);

        try {
            $processor->process($import, $this->commit);
        } catch (Throwable $exception) {
            $import->update([
                'status' => CustomerImport::STATUS_FAILED,
                'completed_at' => now(),
                'error_rows' => array_merge($import->error_rows ?? [], [[
                    'row' => 0,
                    'data' => [],
                    'errors' => [$exception->getMessage()],
                ]]),
            ]);

            throw $exception;
        }
    }
}
