<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $amount_cents
 * @property Carbon $paid_at
 */
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use BelongsToCompany, HasFactory, HasUuidV7;

    public const UPDATED_AT = null;

    public const METHOD_BAR = 'bar';

    public const METHOD_EC = 'ec';

    public const METHOD_UEBERWEISUNG = 'ueberweisung';

    public const METHOD_PAYPAL = 'paypal';

    public const METHOD_SEPA = 'sepa';

    public const METHOD_ONLINE = 'online';

    public const METHOD_VERRECHNUNG = 'verrechnung';

    protected $fillable = [
        'document_id',
        'method',
        'amount_cents',
        'paid_at',
        'reference',
        'recorded_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'paid_at' => 'date',
        ];
    }

    /** @return BelongsTo<BillingDocument, $this> */
    public function document(): BelongsTo
    {
        return $this->belongsTo(BillingDocument::class, 'document_id');
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
