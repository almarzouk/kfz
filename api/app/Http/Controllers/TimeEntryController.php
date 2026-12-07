<?php

namespace App\Http\Controllers;

use App\Domain\People\States\TimeEntryKind;
use App\Domain\People\States\TimeEntrySource;
use App\Domain\People\Support\EmployeeProfileResolver;
use App\Domain\People\Time\ClockIn;
use App\Domain\People\Time\ClockOut;
use App\Domain\People\Time\CorrectTimeEntry;
use App\Domain\People\Time\StartWorkTimer;
use App\Domain\People\Time\StopWorkTimer;
use App\Domain\People\Time\TimesheetBuilder;
use App\Http\Resources\People\TimeEntryResource;
use App\Http\Resources\People\TimesheetResource;
use App\Models\EmployeeProfile;
use App\Models\TimeEntry;
use App\Models\User;
use App\Models\WorkOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class TimeEntryController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('time.admin.view');

        $validated = $request->validate([
            'employee_id' => ['sometimes', 'uuid', 'exists:employee_profiles,id'],
            'from' => ['sometimes', 'date'],
            'to' => ['sometimes', 'date', 'after_or_equal:from'],
            'kind' => ['sometimes', Rule::in(TimeEntryKind::values())],
        ]);

        $query = TimeEntry::query()
            ->with(['employee', 'workOrder'])
            ->orderByDesc('started_at');

        if (isset($validated['employee_id'])) {
            $query->where('employee_id', $validated['employee_id']);
        }

        if (isset($validated['from'])) {
            $query->where('started_at', '>=', Carbon::parse($validated['from'])->startOfDay());
        }

        if (isset($validated['to'])) {
            $query->where('started_at', '<=', Carbon::parse($validated['to'])->endOfDay());
        }

        if (isset($validated['kind'])) {
            $query->where('kind', $validated['kind']);
        }

        return TimeEntryResource::collection($query->get());
    }

    public function running(Request $request): JsonResponse
    {
        $this->authorize('time.track');

        /** @var User $user */
        $user = $request->user();
        $employee = EmployeeProfile::query()
            ->where('user_id', $user->id)
            ->first();

        if ($employee === null) {
            return response()->json(['data' => null]);
        }

        $running = TimeEntry::query()
            ->with('workOrder')
            ->where('employee_id', $employee->id)
            ->where('kind', TimeEntryKind::Work)
            ->whereNull('ended_at')
            ->first();

        return response()->json([
            'data' => $running ? new TimeEntryResource($running) : null,
        ]);
    }

    public function timesheet(Request $request, TimesheetBuilder $timesheetBuilder): TimesheetResource
    {
        $this->authorize('time.admin.view');

        $validated = $request->validate([
            'employee_id' => ['required', 'uuid', 'exists:employee_profiles,id'],
            'month' => ['required', 'date_format:Y-m'],
        ]);

        /** @var EmployeeProfile $employee */
        $employee = EmployeeProfile::query()->findOrFail($validated['employee_id']);

        return new TimesheetResource($timesheetBuilder->build($employee, $validated['month']));
    }

    public function clockIn(Request $request, EmployeeProfileResolver $resolver, ClockIn $clockIn): JsonResponse
    {
        $this->authorize('time.track');

        /** @var User $user */
        $user = $request->user();
        $employee = $resolver->forUser($user);
        $entry = $clockIn->execute($employee, TimeEntrySource::Mobile);

        return (new TimeEntryResource($entry))
            ->response()
            ->setStatusCode(201);
    }

    public function clockOut(Request $request, EmployeeProfileResolver $resolver, ClockOut $clockOut): TimeEntryResource
    {
        $this->authorize('time.track');

        /** @var User $user */
        $user = $request->user();
        $employee = $resolver->forUser($user);
        $entry = $clockOut->execute($employee);

        return new TimeEntryResource($entry);
    }

    public function startWork(
        Request $request,
        EmployeeProfileResolver $resolver,
        StartWorkTimer $startWorkTimer,
    ): JsonResponse {
        $this->authorize('time.track');

        $validated = $request->validate([
            'work_order_id' => ['required', 'uuid', 'exists:work_orders,id'],
            'work_order_item_id' => ['nullable', 'uuid', 'exists:work_order_items,id'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $employee = $resolver->forUser($user);

        /** @var WorkOrder $workOrder */
        $workOrder = WorkOrder::query()->findOrFail($validated['work_order_id']);

        $entry = $startWorkTimer->execute(
            $employee,
            $workOrder,
            $validated['work_order_item_id'] ?? null,
        );

        return (new TimeEntryResource($entry))
            ->response()
            ->setStatusCode(201);
    }

    public function stopWork(
        Request $request,
        EmployeeProfileResolver $resolver,
        StopWorkTimer $stopWorkTimer,
    ): JsonResponse {
        $this->authorize('time.track');

        /** @var User $user */
        $user = $request->user();
        $employee = $resolver->forUser($user);
        $entry = $stopWorkTimer->execute($employee);

        return response()->json([
            'data' => $entry ? new TimeEntryResource($entry) : null,
        ]);
    }

    public function correct(
        Request $request,
        TimeEntry $timeEntry,
        CorrectTimeEntry $correctTimeEntry,
    ): JsonResponse {
        $this->authorize('time.admin.view');

        $validated = $request->validate([
            'started_at' => ['required', 'date'],
            'ended_at' => ['nullable', 'date', 'after:started_at'],
            'adjustment_note' => ['required', 'string', 'max:1000'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $corrected = $correctTimeEntry->execute($timeEntry, $user, $validated);
        $corrected->load(['workOrder', 'adjustedFrom']);

        return (new TimeEntryResource($corrected))
            ->response()
            ->setStatusCode(201);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $this->authorize('time.admin.view');

        $validated = $request->validate([
            'employee_id' => ['required', 'uuid', 'exists:employee_profiles,id'],
            'month' => ['required', 'date_format:Y-m'],
        ]);

        /** @var EmployeeProfile $employee */
        $employee = EmployeeProfile::query()->findOrFail($validated['employee_id']);
        $timesheet = app(TimesheetBuilder::class)->build($employee, $validated['month']);

        $filename = sprintf('zeiterfassung-%s-%s.csv', $employee->id, $validated['month']);

        return response()->streamDownload(function () use ($timesheet): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fputcsv($handle, [
                'datum',
                'art',
                'start',
                'ende',
                'dauer_minuten',
                'auftrag',
                'quelle',
                'korrektur_von',
                'notiz',
            ], ';');

            foreach ($timesheet['entries'] as $entry) {
                fputcsv($handle, [
                    $entry->started_at->toDateString(),
                    $entry->kind->value,
                    $entry->started_at->toIso8601String(),
                    $entry->ended_at?->toIso8601String() ?? '',
                    (int) round($entry->durationSeconds() / 60),
                    $entry->workOrder?->number ?? '',
                    $entry->source->value,
                    $entry->adjusted_from_id ?? '',
                    $entry->adjustment_note ?? '',
                ], ';');
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
