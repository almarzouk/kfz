<?php

namespace App\Http\Controllers;

use App\Domain\Automation\Ledger\AutomationLedgerQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AutomationLedgerController extends Controller
{
    public function index(Request $request, AutomationLedgerQuery $ledgerQuery): JsonResponse
    {
        $this->authorize('automation.view');

        $validated = $request->validate([
            'rule_id' => ['nullable', 'uuid'],
            'status' => ['nullable', 'string', 'in:planned,processing,sent,skipped,failed,cancelled'],
            'customer_id' => ['nullable', 'uuid'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $paginator = $ledgerQuery->paginate($validated);

        return response()->json([
            'data' => collect($paginator->items())
                ->map(fn ($execution): array => $ledgerQuery->serializeExecution($execution))
                ->values(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function filters(): JsonResponse
    {
        $this->authorize('automation.view');

        return response()->json([
            'data' => [
                'statuses' => [
                    ['value' => 'planned', 'label' => 'Geplant'],
                    ['value' => 'sent', 'label' => 'Gesendet'],
                    ['value' => 'skipped', 'label' => 'Übersprungen'],
                    ['value' => 'failed', 'label' => 'Fehlgeschlagen'],
                    ['value' => 'cancelled', 'label' => 'Abgebrochen'],
                ],
                'status_reasons' => [
                    ['value' => 'no_consent', 'label' => 'Keine Einwilligung'],
                    ['value' => 'rate_cap', 'label' => 'Rate-Limit'],
                    ['value' => 'usage_cap', 'label' => 'Plan-Limit'],
                    ['value' => 'goal_met', 'label' => 'Ziel erreicht'],
                    ['value' => 'rule_deactivated', 'label' => 'Regel deaktiviert'],
                    ['value' => 'template_missing_or_send_failed', 'label' => 'Vorlage/Versand fehlgeschlagen'],
                ],
            ],
        ]);
    }
}
