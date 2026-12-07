<?php

namespace App\Http\Controllers;

use App\Domain\Portal\Gdpr\AnonymizeCustomer;
use App\Domain\Portal\Gdpr\ExportCustomerData;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

final class CustomerGdprController extends Controller
{
    public function export(Customer $customer, ExportCustomerData $exportCustomerData): BinaryFileResponse
    {
        $this->authorize('customers.update');

        $zipPath = $exportCustomerData->toZipPath($customer);
        $filename = 'kunde-'.$customer->id.'-export.zip';

        return response()->download($zipPath, $filename)->deleteFileAfterSend(true);
    }

    public function anonymize(Customer $customer, AnonymizeCustomer $anonymizeCustomer): JsonResponse
    {
        // Irreversible erasure: owner only, same gate as processing portal deletion requests.
        $this->authorize('customers.gdpr_erase');

        $anonymizeCustomer->execute($customer);

        return response()->json([
            'data' => [
                'customer_id' => $customer->id,
                'anonymized_at' => $customer->fresh()?->anonymized_at?->toIso8601String(),
            ],
        ]);
    }
}
