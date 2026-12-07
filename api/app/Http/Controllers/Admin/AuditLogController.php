<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\PresentsAdminData;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\PlatformAdmin;
use App\Models\User;
use App\Support\Platform\PlatformQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Platform-wide audit log (every workshop plus platform-admin actions). */
class AuditLogController extends Controller
{
    use PresentsAdminData;

    public function __construct(private PlatformQuery $platform) {}

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'company_id' => ['nullable', 'uuid'],
            'action' => ['nullable', 'string', 'max:150'],
            'actor_type' => ['nullable', 'string', 'max:50'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
        ]);

        $result = $this->platform->read(function () use ($validated): array {
            $query = AuditLog::query()->orderByDesc('created_at')->orderByDesc('id');

            if (! empty($validated['company_id'])) {
                $query->where('company_id', $validated['company_id']);
            }

            if (! empty($validated['action'])) {
                // Prefix match ("platform." finds every platform-admin action).
                $query->where('action', 'like', $validated['action'].'%');
            }

            if (! empty($validated['actor_type'])) {
                $query->where('actor_type', $validated['actor_type']);
            }

            if (! empty($validated['from'])) {
                $query->where('created_at', '>=', Carbon::parse($validated['from'])->startOfDay());
            }

            if (! empty($validated['to'])) {
                $query->where('created_at', '<=', Carbon::parse($validated['to'])->endOfDay());
            }

            $paginator = $query->paginate((int) ($validated['per_page'] ?? 50));
            $items = collect($paginator->items());

            $companyNames = Company::query()
                ->whereIn('id', $items->pluck('company_id')->filter()->unique()->values())
                ->pluck('name', 'id')
                ->all();

            $actorIds = $items->pluck('actor_id')->filter()->unique()->values();
            $actorNames = User::withoutCompanyScope()->whereIn('id', $actorIds)->pluck('name', 'id')->all()
                + PlatformAdmin::query()->whereIn('id', $actorIds)->pluck('name', 'id')->all();

            return [$paginator, $companyNames, $actorNames];
        });

        [$paginator, $companyNames, $actorNames] = $result;

        return response()->json([
            'data' => collect($paginator->items())->map(function (AuditLog $log) use ($companyNames, $actorNames): array {
                $actorId = $log->getAttribute('actor_id');

                return $this->auditEntry($log, $companyNames) + [
                    'actor_name' => is_string($actorId) ? ($actorNames[$actorId] ?? null) : null,
                ];
            })->all(),
            'meta' => $this->paginationMeta($paginator),
        ]);
    }

    public function filters(): JsonResponse
    {
        $data = $this->platform->read(fn (): array => [
            'actions' => AuditLog::query()->distinct()->orderBy('action')->limit(300)->pluck('action')->all(),
            'actor_types' => AuditLog::query()->distinct()->orderBy('actor_type')->pluck('actor_type')->all(),
            'workshops' => Company::query()->orderBy('name')->get(['id', 'name'])
                ->map(fn (Company $company): array => ['id' => $company->id, 'name' => $company->name])
                ->all(),
        ]);

        return response()->json(['data' => $data]);
    }
}
