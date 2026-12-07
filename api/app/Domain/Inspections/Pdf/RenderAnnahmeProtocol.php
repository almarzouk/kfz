<?php

namespace App\Domain\Inspections\Pdf;

use App\Models\Company;
use App\Models\Customer;
use App\Models\InspectionReport;
use App\Models\Vehicle;
use App\Support\Pdf\GotenbergClient;
use Illuminate\Support\Facades\View;

final class RenderAnnahmeProtocol
{
    public function __construct(private readonly GotenbergClient $gotenbergClient) {}

    public function renderHtml(InspectionReport $report): string
    {
        $report->loadMissing(['customer', 'vehicle', 'workOrder', 'performer']);

        /** @var Company $company */
        $company = Company::query()->findOrFail($report->company_id);
        /** @var Customer $customer */
        $customer = $report->customer;
        /** @var Vehicle $vehicle */
        $vehicle = $report->vehicle;

        return View::make('pdf.annahme', [
            'report' => $report,
            'company' => $company,
            'customer' => $customer,
            'vehicle' => $vehicle,
            'generatedAt' => now(),
        ])->render();
    }

    public function renderPdf(InspectionReport $report): string
    {
        return $this->gotenbergClient->renderHtml($this->renderHtml($report));
    }
}
