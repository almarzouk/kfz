<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Database\Factories\CommunicationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $channel
 * @property string $direction
 * @property string|null $subject
 * @property string|null $body_preview
 * @property string $status
 * @property string|null $delivery_status
 * @property Carbon|null $delivered_at
 * @property string $sent_by_type
 * @property string|null $sent_by_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Communication extends Model
{
    /** @use HasFactory<CommunicationFactory> */
    use BelongsToCompany, HasFactory, HasUuidV7;

    protected $fillable = [
        'customer_id',
        'channel',
        'direction',
        'subject',
        'body_preview',
        'body_media_id',
        'status',
        'delivery_status',
        'delivered_at',
        'provider_message_id',
        'related_type',
        'related_id',
        'sent_by_type',
        'sent_by_id',
        'error',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
