<?php

namespace App\Http\Controllers;

use App\Domain\Billing\Payments\CreateDunningDocument;
use App\Domain\Billing\Payments\ReceivablesAgingReport;
use App\Http\Resources\Billing\BillingDocumentResource;
use App\Models\BillingDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReceivablesController extends Controller
{
    public function aging(Request $request, ReceivablesAgingReport $receivablesAgingReport): JsonResponse
    {
        $this->authorize('reports.view_receivables');

        return response()->json(
            $receivablesAgingReport->forCompany($request->user()->company),
        );
    }

    public function dunning(
        Request $request,
        BillingDocument $billingDocument,
        CreateDunningDocument $createDunningDocument,
    ): JsonResponse {
        $this->authorize('dunning.manage');

        $validated = $request->validate([
            'level' => ['required', 'integer', 'min:1', 'max:3'],
            'fee_cents' => ['nullable', 'integer', 'min:0'],
        ]);

        $document = $createDunningDocument->execute(
            $request->user()->company,
            $billingDocument,
            $validated['level'],
            $validated['fee_cents'] ?? null,
            $request->user(),
        );

        return (new BillingDocumentResource($document->load(['customer', 'vehicle', 'items', 'relatedDocument'])))
            ->response()
            ->setStatusCode(201);
    }
}
