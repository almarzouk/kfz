<?php

namespace App\Http\Resources\Crm;

use App\Models\CustomerImport;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CustomerImport */
class CustomerImportResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'original_filename' => $this->original_filename,
            'status' => $this->status,
            'mapping' => $this->mapping,
            'stats' => $this->stats,
            'dedupe_report' => $this->dedupe_report ?? [],
            'error_rows' => $this->error_rows ?? [],
            'processed_rows' => $this->processed_rows,
            'total_rows' => $this->total_rows,
            'progress_percent' => $this->total_rows > 0
                ? (int) round(($this->processed_rows / $this->total_rows) * 100)
                : 0,
            'started_at' => $this->started_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
