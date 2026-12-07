<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Platform\Admin\WorkshopAdministration;
use App\Http\Controllers\Admin\Concerns\PresentsAdminData;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\User;
use App\Support\Platform\PlatformQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Workshop staff across all tenants: read-only list plus lock/unlock. */
class UserController extends Controller
{
    use PresentsAdminData;

    public function __construct(private PlatformQuery $platform) {}

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'company_id' => ['nullable', 'uuid'],
            'status' => ['nullable', Rule::in(['active', 'locked'])],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
        ]);

        [$paginator, $roles] = $this->platform->read(function () use ($validated): array {
            $query = User::withoutCompanyScope()
                ->with('company')
                ->orderBy('name');

            $search = trim((string) ($validated['search'] ?? ''));
            if ($search !== '') {
                $like = '%'.mb_strtolower($search).'%';
                $query->where(fn (Builder $q) => $q
                    ->whereRaw('lower(name) like ?', [$like])
                    ->orWhereRaw('lower(email) like ?', [$like]));
            }

            if (! empty($validated['company_id'])) {
                $query->where('company_id', $validated['company_id']);
            }

            match ($validated['status'] ?? null) {
                'active' => $query->whereNull('disabled_at'),
                'locked' => $query->whereNotNull('disabled_at'),
                default => null,
            };

            $paginator = $query->paginate((int) ($validated['per_page'] ?? 25));
            $ids = collect($paginator->items())->map(fn (User $user): string => $user->id)->values()->all();

            return [$paginator, $this->rolesFor($ids)];
        });

        return response()->json([
            'data' => collect($paginator->items())
                ->map(fn (User $user): array => $this->userSummary($user, $roles[$user->id] ?? [], $user->company))
                ->all(),
            'meta' => $this->paginationMeta($paginator),
        ]);
    }

    public function lock(string $user, WorkshopAdministration $admin): JsonResponse
    {
        $model = $this->findUser($user);
        $admin->lockUser($model);

        return $this->present($user);
    }

    public function unlock(string $user, WorkshopAdministration $admin): JsonResponse
    {
        $model = $this->findUser($user);
        $admin->unlockUser($model);

        return $this->present($user);
    }

    private function present(string $id): JsonResponse
    {
        $data = $this->platform->read(function () use ($id): array {
            $user = $this->findUser($id);
            $company = Company::query()->find($user->company_id);

            return $this->userSummary($user, $this->rolesFor([$user->id])[$user->id] ?? [], $company);
        });

        return response()->json(['data' => $data]);
    }

    private function findUser(string $id): User
    {
        return $this->platform->read(fn (): User => User::withoutCompanyScope()->findOrFail($id));
    }
}
