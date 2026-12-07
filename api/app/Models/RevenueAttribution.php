<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $source_type
 * @property string $source_id
 * @property int $amount_cents
 */
class RevenueAttribution extends Model
{
    use BelongsToCompany, HasUuidV7;

    public const SOURCE_AUTOMATION_OCCURRENCE = 'automation_occurrence';

    protected $fillable = [
        'source_type',
        'source_id',
        'billing_document_id',
        'rule_id',
        'amount_cents',
    ];

    /** @return BelongsTo<BillingDocument, $this> */
    public function billingDocument(): BelongsTo
    {
        return $this->belongsTo(BillingDocument::class, 'billing_document_id');
    }

    /** @return BelongsTo<AutomationRule, $this> */
    public function rule(): BelongsTo
    {
        return $this->belongsTo(AutomationRule::class, 'rule_id');
    }
}
