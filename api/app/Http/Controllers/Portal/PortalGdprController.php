<?php

namespace App\Http\Controllers\Portal;

use App\Domain\Portal\Actions\RequestPortalAccountDeletion;
use App\Domain\Portal\Gdpr\ExportCustomerData;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Portal\Concerns\ResolvesPortalCustomer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class PortalGdprController extends Controller
{
    use ResolvesPortalCustomer;

    public function export(Request $request, ExportCustomerData $exportCustomerData): BinaryFileResponse
    {
        $account = $this->portalAccount($request);
        $customer = $account->customer;
        abort_if($customer === null, 404);

        $zipPath = $exportCustomerData->toZipPath($customer);
        $filename = 'werkstatt-export-'.now()->format('Y-m-d').'.zip';

        return response()->download($zipPath, $filename)->deleteFileAfterSend(true);
    }

    public function requestDeletion(
        Request $request,
        RequestPortalAccountDeletion $requestPortalAccountDeletion,
    ): JsonResponse {
        $account = $this->portalAccount($request);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:2000'],
        ]);

        $record = $requestPortalAccountDeletion->execute($account, $validated['reason'] ?? null);

        return response()->json([
            'data' => [
                'id' => $record->id,
                'status' => $record->status,
                'requested_at' => $record->requested_at->toIso8601String(),
            ],
        ], 201);
    }
}
