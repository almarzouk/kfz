<?php

namespace App\Http\Controllers;

use App\Domain\Kiosk\PairKioskStation;
use App\Domain\Kiosk\ProcessKioskAction;
use App\Domain\Kiosk\ResolveKioskEmployee;
use App\Domain\Kiosk\SyncKioskEvents;
use App\Http\Resources\Kiosk\KioskStationResource;
use App\Http\Resources\People\TimeEntryResource;
use App\Models\EmployeeProfile;
use App\Models\KioskStation;
use App\Models\WorkOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

final class KioskController extends Controller
{
    public function pair(Request $request, PairKioskStation $pairKioskStation): JsonResponse
    {
        $validated = $request->validate([
            'pairing_code' => ['required', 'string', 'size:8'],
        ]);

        $result = $pairKioskStation->execute($validated['pairing_code']);

        return response()->json([
            'data' => [
                'station_token' => $result['station_token'],
                'station' => new KioskStationResource($result['station']),
                'company_name' => $result['station']->company?->name,
            ],
        ]);
    }

    public function session(Request $request): JsonResponse
    {
        /** @var KioskStation $station */
        $station = $request->attributes->get('kiosk_station');

        return response()->json([
            'data' => [
                'station' => new KioskStationResource($station),
                'company_name' => $station->company?->name,
            ],
        ]);
    }

    public function identify(Request $request, ResolveKioskEmployee $resolveEmployee): JsonResponse
    {
        $validated = $request->validate([
            'badge_token' => ['nullable', 'string', 'max:64'],
            'pin' => ['nullable', 'string', 'regex:/^\d{4,6}$/'],
            'employee_id' => ['nullable', 'uuid'],
        ]);

        if (isset($validated['badge_token'])) {
            $employee = $resolveEmployee->byBadge($validated['badge_token']);
        } elseif (isset($validated['pin'])) {
            $employee = $resolveEmployee->byPin(
                $validated['pin'],
                $validated['employee_id'] ?? null,
            );
        } else {
            abort(422, 'Badge oder PIN erforderlich.');
        }

        return response()->json([
            'data' => [
                'id' => $employee->id,
                'display_name' => $employee->displayName(),
                'color' => $employee->color,
            ],
        ]);
    }

    public function action(Request $request, ProcessKioskAction $processAction): JsonResponse
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'uuid', 'exists:employee_profiles,id'],
            'action' => ['required', 'in:kommen,pause,gehen,work_start'],
            'work_order_id' => ['nullable', 'uuid', 'exists:work_orders,id'],
            'work_order_number' => ['nullable', 'string', 'max:40'],
            'occurred_at' => ['nullable', 'date'],
        ]);

        $employee = EmployeeProfile::query()->findOrFail($validated['employee_id']);

        $workOrder = null;

        if (isset($validated['work_order_id'])) {
            $workOrder = WorkOrder::query()->findOrFail($validated['work_order_id']);
        } elseif (isset($validated['work_order_number'])) {
            $workOrder = WorkOrder::query()
                ->where('number', $validated['work_order_number'])
                ->firstOrFail();
        }

        $occurredAt = isset($validated['occurred_at'])
            ? Carbon::parse($validated['occurred_at'])
            : null;

        $result = $processAction->execute(
            $employee,
            $validated['action'],
            $occurredAt,
            $workOrder,
        );

        return response()->json([
            'data' => [
                'action' => $result['action'],
                'entry' => $result['entry'] ? new TimeEntryResource($result['entry']) : null,
            ],
        ]);
    }

    public function sync(Request $request, SyncKioskEvents $syncKioskEvents): JsonResponse
    {
        /** @var KioskStation $station */
        $station = $request->attributes->get('kiosk_station');

        $validated = $request->validate([
            'events' => ['required', 'array', 'min:1'],
            'events.*.client_event_id' => ['required', 'string', 'max:64'],
            'events.*.action' => ['required', 'in:kommen,pause,gehen,work_start'],
            'events.*.occurred_at' => ['required', 'date'],
            'events.*.employee_id' => ['nullable', 'uuid'],
            'events.*.badge_token' => ['nullable', 'string', 'max:64'],
            'events.*.work_order_id' => ['nullable', 'uuid'],
            'events.*.work_order_number' => ['nullable', 'string', 'max:40'],
        ]);

        $results = $syncKioskEvents->execute($station, $validated['events']);

        return response()->json(['data' => $results]);
    }
}
