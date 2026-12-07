<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property array<string, mixed> $payload
 * @property string $content_hash
 */
class QuoteDecisionSnapshot extends Model
{
    use BelongsToCompany, HasUuidV7;

    public $timestamps = false;

    protected $fillable = [
        'work_order_id',
        'approval_token_id',
        'payload',
        'content_hash',
        'created_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<WorkOrder, $this> */
    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    /** @return BelongsTo<ApprovalToken, $this> */
    public function approvalToken(): BelongsTo
    {
        return $this->belongsTo(ApprovalToken::class);
    }
}
