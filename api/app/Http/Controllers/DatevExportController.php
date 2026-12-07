<?php

namespace App\Http\Controllers;

use App\Domain\Billing\Datev\GenerateDatevExport;
use App\Models\Company;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class DatevExportController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $this->authorize('invoices.manage');

        $company = Company::query()->findOrFail(auth()->user()->company_id);
        $locked = $company->settings['datev']['locked_periods'] ?? [];

        return response()->json(['data' => ['locked_periods' => $locked]]);
    }

    public function export(Request $request, GenerateDatevExport $generator): BinaryFileResponse
    {
        $this->authorize('invoices.manage');

        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:2020', 'max:2100'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        $company = Company::query()->findOrFail(auth()->user()->company_id);
        $result = $generator->execute($company, (int) $validated['year'], (int) $validated['month']);

        return response()->file($result['zip_path'], [
            'Content-Type' => 'application/zip',
            'Content-Disposition' => 'attachment; filename="'.$result['filename'].'"',
        ])->deleteFileAfterSend(true);
    }
}
