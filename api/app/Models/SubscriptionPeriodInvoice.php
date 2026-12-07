<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubscriptionPeriodInvoice extends Model
{
    use BelongsToCompany, HasUuidV7;

    public $timestamps = false;

    protected $fillable = [
        'subscription_id',
        'period_start',
        'period_end',
        'billing_document_id',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<CustomerSubscription, $this> */
    public function subscription(): BelongsTo
    {
        return $this->belongsTo(CustomerSubscription::class, 'subscription_id');
    }

    /** @return BelongsTo<BillingDocument, $this> */
    public function billingDocument(): BelongsTo
    {
        return $this->belongsTo(BillingDocument::class);
    }
}
