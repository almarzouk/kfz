<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $status
 * @property string $stored_path
 * @property string $file_hash
 * @property array<string, string>|null $mapping
 * @property array<string, int>|null $stats
 * @property list<array<string, mixed>>|null $dedupe_report
 * @property list<array<string, mixed>>|null $error_rows
 * @property Carbon|null $started_at
 * @property Carbon|null $completed_at
 */
class CustomerImport extends Model
{
    use BelongsToCompany, HasUuidV7;

    public const STATUS_UPLOADED = 'uploaded';

    public const STATUS_MAPPED = 'mapped';

    public const STATUS_DRY_RUN = 'dry_run';

    public const STATUS_PROCESSING = 'processing';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'created_by',
        'original_filename',
        'stored_path',
        'file_hash',
        'status',
        'mapping',
        'stats',
        'dedupe_report',
        'error_rows',
        'processed_rows',
        'total_rows',
        'started_at',
        'completed_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'mapping' => 'array',
            'stats' => 'array',
            'dedupe_report' => 'array',
            'error_rows' => 'array',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
