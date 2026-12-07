<?php

namespace App\Http\Controllers;

use App\Domain\Platform\Gdpr\ExportTenantData;
use App\Domain\Portal\Gdpr\AnonymizeCustomer;
use App\Models\Company;
use App\Models\CustomerConsent;
use App\Models\PortalDeletionRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class TenantGdprController extends Controller
{
    public function export(Request $request, ExportTenantData $exportTenantData): BinaryFileResponse
    {
        $this->authorize('settings.manage');

        $company = Company::query()->findOrFail($request->user()->company_id);
        $result = $exportTenantData->toZipPath($company);

        return response()->file($result['zip_path'], [
            'Content-Type' => 'application/zip',
            'Content-Disposition' => 'attachment; filename="'.$result['filename'].'"',
        ])->deleteFileAfterSend(true);
    }

    public function consentAudit(Request $request): JsonResponse
    {
        $this->authorize('settings.manage');

        $rows = CustomerConsent::query()
            ->with('customer:id,first_name,last_name,company_name,email')
            ->orderByDesc('created_at')
            ->paginate(100);

        return response()->json([
            'data' => $rows->map(fn (CustomerConsent $consent): array => [
                'id' => $consent->id,
                'customer_id' => $consent->customer_id,
                'customer_label' => trim(($consent->customer?->first_name ?? '').' '.($consent->customer?->last_name ?? '')) ?: $consent->customer?->company_name,
                'channel' => $consent->channel,
                'granted' => $consent->granted,
                'source' => $consent->source,
                'created_at' => $consent->created_at?->toIso8601String(),
            ]),
            'meta' => [
                'current_page' => $rows->currentPage(),
                'total' => $rows->total(),
            ],
        ]);
    }

    public function deletionRequests(): JsonResponse
    {
        $this->authorize('customers.view');

        $requests = PortalDeletionRequest::query()
            ->with(['customer', 'portalAccount'])
            ->where('status', PortalDeletionRequest::STATUS_PENDING)
            ->orderByDesc('requested_at')
            ->get();

        return response()->json(['data' => $requests]);
    }

    public function processDeletion(
        string $id,
        AnonymizeCustomer $anonymizeCustomer,
    ): JsonResponse {
        $this->authorize('customers.gdpr_erase');

        $deletionRequest = PortalDeletionRequest::query()->findOrFail($id);

        if ($deletionRequest->status !== PortalDeletionRequest::STATUS_PENDING) {
            abort(409, 'Anfrage wurde bereits bearbeitet.');
        }

        $customer = $deletionRequest->customer;
        if ($customer === null) {
            abort(404);
        }

        $anonymizeCustomer->execute($customer);
        $deletionRequest->update([
            'status' => PortalDeletionRequest::STATUS_COMPLETED,
            'processed_at' => now(),
        ]);

        return response()->json(['data' => ['status' => 'completed']]);
    }
}
