<?php

namespace App\Domain\People\Time;

use App\Domain\People\States\TimeEntrySource;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Support\Carbon;

final class CorrectTimeEntry
{
    /** @param array<string, mixed> $input */
    public function execute(TimeEntry $original, User $actor, array $input): TimeEntry
    {
        return TimeEntry::query()->create([
            'employee_id' => $original->employee_id,
            'kind' => $original->kind,
            'work_order_id' => $original->work_order_id,
            'work_order_item_id' => $original->work_order_item_id,
            'started_at' => Carbon::parse($input['started_at']),
            'ended_at' => isset($input['ended_at']) ? Carbon::parse($input['ended_at']) : null,
            'source' => TimeEntrySource::Manual,
            'adjusted_from_id' => $original->id,
            'adjusted_by' => $actor->id,
            'adjustment_note' => $input['adjustment_note'] ?? null,
        ]);
    }
}
