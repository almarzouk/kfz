<?php

namespace App\Http\Controllers;

use App\Domain\Billing\Actions\CreateBillingDocumentFromWorkOrder;
use App\Domain\Billing\Actions\CreateCreditNote;
use App\Domain\Billing\Actions\FinalizeBillingDocument;
use App\Domain\Billing\Actions\SendBillingDocument;
use App\Domain\Billing\Actions\UpdateBillingDocument;
use App\Domain\Billing\Media\ArchiveBillingDocumentPdf;
use App\Domain\Billing\Pdf\RenderBillingDocument;
use App\Domain\Billing\States\BillingDocumentType;
use App\Http\Resources\Billing\BillingDocumentResource;
use App\Models\BillingDocument;
use App\Models\BillingDocumentFile;
use App\Models\WorkOrder;
use App\Support\Tenancy\CurrentTenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class BillingDocumentController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'type' => ['nullable', Rule::in(BillingDocumentType::values())],
            'status' => ['nullable', 'string', 'max:40'],
            'customer_id' => ['nullable', 'uuid'],
            'work_order_id' => ['nullable', 'uuid'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        if (! empty($validated['type']) && in_array($validated['type'], ['quote', 'order_confirmation'], true)) {
            $this->authorize('quotes.manage');
        } else {
            $this->authorize('invoices.manage');
        }

        $query = BillingDocument::query()
            ->with(['customer', 'vehicle', 'workOrder'])
            ->orderByDesc('updated_at');

        if (! empty($validated['type'])) {
            $query->where('type', $validated['type']);
        }

        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        if (! empty($validated['customer_id'])) {
            $query->where('customer_id', $validated['customer_id']);
        }

        if (! empty($validated['work_order_id'])) {
            $query->where('work_order_id', $validated['work_order_id']);
        }

        return BillingDocumentResource::collection(
            $query->paginate($validated['per_page'] ?? 25)->withQueryString(),
        );
    }

    public function show(BillingDocument $billingDocument): BillingDocumentResource
    {
        $this->authorizeBillingDocument($billingDocument);

        $billingDocument->load(['customer', 'vehicle', 'workOrder', 'items', 'relatedDocument']);

        return new BillingDocumentResource($billingDocument);
    }

    public function fromWorkOrder(
        Request $request,
        WorkOrder $workOrder,
        CreateBillingDocumentFromWorkOrder $createBillingDocumentFromWorkOrder,
    ): JsonResponse {
        $validated = $request->validate([
            'type' => ['required', Rule::in([BillingDocumentType::Quote->value, BillingDocumentType::Invoice->value])],
        ]);

        $type = BillingDocumentType::from($validated['type']);
        $this->authorize($type === BillingDocumentType::Quote ? 'quotes.manage' : 'invoices.manage');

        $company = $request->user()->company;
        $document = $createBillingDocumentFromWorkOrder->execute($company, $workOrder, $type);

        return (new BillingDocumentResource($document))
            ->response()
            ->setStatusCode(201);
    }

    public function update(
        Request $request,
        BillingDocument $billingDocument,
        UpdateBillingDocument $updateBillingDocument,
    ): BillingDocumentResource {
        $this->authorizeBillingDocument($billingDocument);

        $validated = $request->validate([
            'issue_date' => ['nullable', 'date'],
            'service_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'valid_until' => ['nullable', 'date'],
            'payment_terms' => ['nullable', 'string', 'max:2000'],
            'footer_text' => ['nullable', 'string', 'max:5000'],
        ]);

        $document = $updateBillingDocument->execute(
            $request->user()->company,
            $billingDocument,
            $validated,
        );

        return new BillingDocumentResource($document);
    }

    public function previewHtml(
        BillingDocument $billingDocument,
        RenderBillingDocument $renderBillingDocument,
    ): Response {
        $this->authorizeBillingDocument($billingDocument);

        $billingDocument->load(['items', 'customer', 'vehicle']);

        return response(
            $renderBillingDocument->renderHtml($billingDocument, request()->user()->company),
            200,
            ['Content-Type' => 'text/html; charset=UTF-8'],
        );
    }

    public function previewPdf(
        BillingDocument $billingDocument,
        RenderBillingDocument $renderBillingDocument,
    ): Response {
        $this->authorizeBillingDocument($billingDocument);

        $billingDocument->load(['items', 'customer', 'vehicle']);
        $pdfBytes = $renderBillingDocument->renderPdf($billingDocument, request()->user()->company);
        $filename = ($billingDocument->number ?? 'entwurf').'.pdf';

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }

    public function pdf(
        BillingDocument $billingDocument,
        ArchiveBillingDocumentPdf $archiveBillingDocumentPdf,
        RenderBillingDocument $renderBillingDocument,
    ): Response {
        $this->authorizeBillingDocument($billingDocument);

        $pdfBytes = $billingDocument->pdf_media_id !== null
            ? $archiveBillingDocumentPdf->read($billingDocument)
            : $renderBillingDocument->renderPdf($billingDocument, request()->user()->company);

        $filename = ($billingDocument->number ?? 'entwurf').'.pdf';

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$filename.'"',
        ]);
    }

    public function xml(BillingDocument $billingDocument): Response|JsonResponse
    {
        $this->authorizeBillingDocument($billingDocument);

        if ($billingDocument->xml_media_id === null) {
            return response()->json([
                'type' => 'about:blank',
                'title' => 'Keine E-Rechnung',
                'status' => 404,
            ], 404);
        }

        $file = BillingDocumentFile::query()->findOrFail($billingDocument->xml_media_id);
        $contents = Storage::disk($file->disk)->get($file->path);

        return response($contents, 200, [
            'Content-Type' => 'application/xml',
            'Content-Disposition' => 'attachment; filename="'.($billingDocument->number ?? 'invoice').'.xml"',
        ]);
    }

    public function send(
        Request $request,
        BillingDocument $billingDocument,
        SendBillingDocument $sendBillingDocument,
    ): BillingDocumentResource {
        $this->authorizeBillingDocument($billingDocument);

        $document = $sendBillingDocument->execute($billingDocument, $request->user());

        return new BillingDocumentResource($document);
    }

    public function signedDownload(
        string $billingDocument,
        ArchiveBillingDocumentPdf $archiveBillingDocumentPdf,
    ): Response {
        $document = BillingDocument::withoutCompanyScope()->whereKey($billingDocument)->firstOrFail();

        CurrentTenant::set($document->company_id);
        CurrentTenant::applyDatabaseContext();

        try {
            $pdfBytes = $archiveBillingDocumentPdf->read($document);
        } finally {
            CurrentTenant::clearDatabaseContext();
            CurrentTenant::forget();
        }

        $filename = ($document->number ?? 'beleg').'.pdf';

        return response($pdfBytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function finalize(
        Request $request,
        BillingDocument $billingDocument,
        FinalizeBillingDocument $finalizeBillingDocument,
    ): BillingDocumentResource {
        $this->authorizeBillingDocument($billingDocument);

        $document = $finalizeBillingDocument->execute(
            $request->user()->company,
            $billingDocument,
            $request->user(),
        );

        return new BillingDocumentResource($document);
    }

    public function creditNote(
        Request $request,
        BillingDocument $billingDocument,
        CreateCreditNote $createCreditNote,
    ): JsonResponse {
        $this->authorize('invoices.manage');

        $creditNote = $createCreditNote->execute(
            $request->user()->company,
            $billingDocument,
            $request->user(),
        );

        return (new BillingDocumentResource($creditNote))
            ->response()
            ->setStatusCode(201);
    }

    private function authorizeBillingDocument(BillingDocument $billingDocument): void
    {
        $type = $billingDocument->type instanceof BillingDocumentType
            ? $billingDocument->type
            : BillingDocumentType::from((string) $billingDocument->type);

        $permission = in_array($type, [BillingDocumentType::Quote, BillingDocumentType::OrderConfirmation], true)
            ? 'quotes.manage'
            : 'invoices.manage';

        $this->authorize($permission);
    }
}
