<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\PresentsAdminData;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Support\Platform\PlatformQuery;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Read-only viewer for the demo SMS outbox. The table is optional (it may not
 * exist yet, and its exact columns are not fixed), so this inspects the schema
 * and maps well-known column names, falling back to an empty state.
 */
class SmsOutboxController extends Controller
{
    use PresentsAdminData;

    private const RECIPIENT_COLUMNS = ['to', 'recipient', 'phone', 'to_phone', 'phone_number', 'to_number'];

    private const BODY_COLUMNS = ['body', 'message', 'text', 'content'];

    private const STATUS_COLUMNS = ['status', 'state'];

    private const TIME_COLUMNS = ['created_at', 'sent_at', 'queued_at'];

    public function __construct(private PlatformQuery $platform) {}

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'company_id' => ['nullable', 'uuid'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:100'],
        ]);

        $table = $this->outboxTable();

        if ($table === null) {
            return response()->json([
                'data' => [],
                'meta' => ['available' => false, 'table' => null, 'current_page' => 1, 'last_page' => 1, 'per_page' => 0, 'total' => 0],
            ]);
        }

        $columns = array_values(Schema::getColumnListing($table));
        $timeColumn = $this->firstOf(self::TIME_COLUMNS, $columns);

        [$paginator, $companyNames] = $this->platform->read(function () use ($table, $columns, $timeColumn, $validated): array {
            $query = DB::table($table);

            if ($timeColumn !== null) {
                $query->orderByDesc($timeColumn);
            }

            if (! empty($validated['company_id']) && in_array('company_id', $columns, true)) {
                $query->where('company_id', $validated['company_id']);
            }

            $paginator = $query->paginate((int) ($validated['per_page'] ?? 50));

            $companyIds = in_array('company_id', $columns, true)
                ? collect($paginator->items())->pluck('company_id')->filter()->unique()->values()->all()
                : [];

            return [$paginator, Company::query()->whereIn('id', $companyIds)->pluck('name', 'id')->all()];
        });

        $recipient = $this->firstOf(self::RECIPIENT_COLUMNS, $columns);
        $body = $this->firstOf(self::BODY_COLUMNS, $columns);
        $status = $this->firstOf(self::STATUS_COLUMNS, $columns);

        $rows = collect($paginator->items())->map(function (object $row) use ($recipient, $body, $status, $timeColumn, $companyNames): array {
            $values = (array) $row;
            $companyId = isset($values['company_id']) ? (string) $values['company_id'] : null;

            return [
                'id' => isset($values['id']) ? (string) $values['id'] : null,
                'company_id' => $companyId,
                'company_name' => $companyId !== null ? ($companyNames[$companyId] ?? null) : null,
                'recipient' => $recipient !== null ? $this->stringOrNull($values[$recipient] ?? null) : null,
                'body' => $body !== null ? $this->stringOrNull($values[$body] ?? null) : null,
                'status' => $status !== null ? $this->stringOrNull($values[$status] ?? null) : null,
                'created_at' => $timeColumn !== null ? $this->stringOrNull($values[$timeColumn] ?? null) : null,
            ];
        })->all();

        return response()->json([
            'data' => $rows,
            'meta' => ['available' => true, 'table' => $table] + $this->paginationMeta($paginator),
        ]);
    }

    private function outboxTable(): ?string
    {
        $candidates = config('platform_admin.sms_outbox_tables', []);

        foreach (is_array($candidates) ? $candidates : [] as $table) {
            if (is_string($table) && $table !== '' && Schema::hasTable($table)) {
                return $table;
            }
        }

        return null;
    }

    /**
     * @param  list<string>  $candidates
     * @param  list<string>  $columns
     */
    private function firstOf(array $candidates, array $columns): ?string
    {
        foreach ($candidates as $candidate) {
            if (in_array($candidate, $columns, true)) {
                return $candidate;
            }
        }

        return null;
    }

    private function stringOrNull(mixed $value): ?string
    {
        return is_scalar($value) ? (string) $value : null;
    }
}
