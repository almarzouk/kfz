<?php

namespace App\Http\Controllers\Portal;

use App\Domain\Billing\Media\ArchiveBillingDocumentPdf;
use App\Domain\Billing\States\BillingDocumentStatus;
use App\Domain\Billing\States\BillingDocumentType;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Portal\Concerns\ResolvesPortalCustomer;
use App\Http\Resources\Portal\PortalInvoiceResource;
use App\Models\BillingDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class PortalInvoiceController extends Controller
{
    use ResolvesPortalCustomer;

    public function index(Request $request): JsonResponse
    {
        $account = $this->portalAccount($request);

        $documents = BillingDocument::query()
            ->with('vehicle')
            ->where('customer_id', $account->customer_id)
            ->where('status', '!=', BillingDocumentStatus::Draft->value)
            ->whereIn('type', [
                BillingDocumentType::Invoice->value,
                BillingDocumentType::CreditNote->value,
                BillingDocumentType::PaymentReminder->value,
                BillingDocumentType::DunningNotice->value,
            ])
            ->orderByDesc('issue_date')
            ->get();

        return response()->json([
            'data' => PortalInvoiceResource::collection($documents)->resolve(),
        ]);
    }

    public function pdf(
        BillingDocument $billingDocument,
        Request $request,
        ArchiveBillingDocumentPdf $archiveBillingDocumentPdf,
    ): Response {
        $account = $this->portalAccount($request);
        $this->authorizePortalBillingDocument($account, $billingDocument);

        $pdfBytes = $billingDocument->pdf_media_id !== null
            ? $archiveBillingDocumentPdf->read($billingDocument)
            : abort(404);

        $filename = ($billingDocument->number ?? 'rechnung').'.pdf';

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }
}
