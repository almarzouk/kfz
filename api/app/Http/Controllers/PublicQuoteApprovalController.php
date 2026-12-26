<?php

namespace App\Http\Controllers;

use App\Domain\Crm\Support\CustomerDisplayName;
use App\Domain\Portal\Support\PortalBrandingResolver;
use App\Domain\WorkOrders\Actions\ProcessQuoteApproval;
use App\Http\Resources\WorkOrders\WorkOrderMediaPortalResource;
use App\Models\ApprovalToken;
use App\Models\Company;
use App\Models\WorkOrderItem;
use App\Models\WorkOrderMedia;
use App\Support\Tenancy\CurrentTenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

final class PublicQuoteApprovalController extends Controller
{
    public function show(string $token, PortalBrandingResolver $brandingResolver): JsonResponse
    {
        $approvalToken = $this->resolveToken($token);

        if ($approvalToken === null) {
            return response()->json([
                'type' => 'about:blank',
                'title' => 'Link ungültig',
                'status' => 404,
                'detail' => 'Der Freigabe-Link ist ungültig, abgelaufen oder wurde bereits verwendet.',
            ], 404);
        }

        $workOrder = $approvalToken->workOrder()
            ->with(['customer', 'vehicle', 'items'])
            ->firstOrFail();

        $company = Company::query()->findOrFail($approvalToken->company_id);

        $media = WorkOrderMedia::query()
            ->where('work_order_id', $workOrder->id)
            ->shareable()
            ->orderBy('created_at')
            ->get();

        return response()->json([
            'data' => [
                'work_order' => [
                    'id' => $workOrder->id,
                    'number' => $workOrder->number,
                    'status' => $workOrder->status,
                ],
                'company' => [
                    'name' => $company->name,
                    'phone' => $company->phone,
                ],
                'branding' => $brandingResolver->forCompany($company),
                'customer_name' => $workOrder->customer
                    ? CustomerDisplayName::for($workOrder->customer)
                    : null,
                'vehicle' => $workOrder->vehicle ? [
                    'plate' => $workOrder->vehicle->plate,
                    'model' => trim(($workOrder->vehicle->brand ?? '').' '.($workOrder->vehicle->model ?? '')),
                    'color' => $workOrder->vehicle->color,
                ] : null,
                'items' => $workOrder->items
                    ->filter(fn (WorkOrderItem $item): bool => $item->approval_status === WorkOrderItem::APPROVAL_PENDING)
                    ->map(fn (WorkOrderItem $item): array => [
                        'id' => $item->id,
                        'type' => $item->type,
                        'title' => $item->title,
                        'description' => $item->description,
                        'qty' => (float) $item->qty,
                        'unit' => $item->unit,
                        'unit_price_cents' => $item->unit_price_cents,
                        'line_total_cents' => (int) round($item->qty * $item->unit_price_cents),
                    ])
                    ->values()
                    ->all(),
                'photos' => $media->map(fn (WorkOrderMedia $item): array => [
                    ...(new WorkOrderMediaPortalResource($item))->resolve(),
                    'download_url' => url('/api/v1/public/quote-approvals/'.$token.'/media/'.$item->id),
                ])->values()->all(),
                'expires_at' => $approvalToken->expires_at->toIso8601String(),
            ],
        ]);
    }

    public function media(string $token, string $mediaId)
    {
        $approvalToken = $this->resolveToken($token);

        if ($approvalToken === null) {
            abort(404);
        }

        $media = WorkOrderMedia::query()
            ->where('work_order_id', $approvalToken->work_order_id)
            ->whereKey($mediaId)
            ->shareable()
            ->firstOrFail();

        return Storage::disk($media->disk)->download($media->path, $media->original_filename);
    }

    public function store(Request $request, string $token, ProcessQuoteApproval $processQuoteApproval): JsonResponse
    {
        $approvalToken = $this->resolveToken($token);

        if ($approvalToken === null) {
            return response()->json([
                'type' => 'about:blank',
                'title' => 'Link ungültig',
                'status' => 404,
                'detail' => 'Der Freigabe-Link ist ungültig, abgelaufen oder wurde bereits verwendet.',
            ], 404);
        }

        $validated = $request->validate([
            'approved_item_ids' => ['required', 'array'],
            'approved_item_ids.*' => ['uuid'],
            'declined_item_ids' => ['sometimes', 'array'],
            'declined_item_ids.*' => ['uuid'],
            'item_comments' => ['sometimes', 'array'],
            'item_comments.*' => ['nullable', 'string', 'max:1000'],
        ]);

        $result = $processQuoteApproval->execute(
            $approvalToken,
            $validated['approved_item_ids'],
            $validated['declined_item_ids'] ?? [],
            $validated['item_comments'] ?? [],
        );

        return response()->json(['data' => $result]);
    }

    private function resolveToken(string $plainToken): ?ApprovalToken
    {
        $hashed = hash('sha256', $plainToken);

        $token = ApprovalToken::query()
            ->withoutGlobalScopes()
            ->with('workOrder')
            ->where('token', $hashed)
            ->first();

        if ($token === null || ! $token->isValid()) {
            return null;
        }

        CurrentTenant::set($token->company_id);
        CurrentTenant::applyDatabaseContext();

        return $token;
    }
}
