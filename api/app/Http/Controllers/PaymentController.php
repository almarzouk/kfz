<?php

namespace App\Http\Controllers;

use App\Domain\Billing\Payments\RecordPayment;
use App\Http\Resources\Billing\PaymentResource;
use App\Models\BillingDocument;
use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('payments.manage');

        $validated = $request->validate([
            'document_id' => ['nullable', 'uuid'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Payment::query()
            ->with(['document.customer'])
            ->orderByDesc('paid_at')
            ->orderByDesc('created_at');

        if (! empty($validated['document_id'])) {
            $query->where('document_id', $validated['document_id']);
        }

        return PaymentResource::collection(
            $query->paginate($validated['per_page'] ?? 25)->withQueryString(),
        );
    }

    public function store(
        Request $request,
        BillingDocument $billingDocument,
        RecordPayment $recordPayment,
    ): JsonResponse {
        $this->authorize('payments.manage');

        $validated = $request->validate([
            'method' => ['required', Rule::in([
                Payment::METHOD_BAR,
                Payment::METHOD_EC,
                Payment::METHOD_UEBERWEISUNG,
                Payment::METHOD_PAYPAL,
                Payment::METHOD_SEPA,
                Payment::METHOD_ONLINE,
                Payment::METHOD_VERRECHNUNG,
            ])],
            'amount_cents' => ['required', 'integer', 'min:1'],
            'paid_at' => ['required', 'date'],
            'reference' => ['nullable', 'string', 'max:120'],
        ]);

        $payment = $recordPayment->execute(
            $billingDocument,
            $validated,
            $request->user(),
        );

        return (new PaymentResource($payment->load('document.customer')))
            ->response()
            ->setStatusCode(201);
    }
}
