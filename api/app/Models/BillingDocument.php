<?php

namespace App\Models;

use App\Domain\Billing\States\BillingDocumentStatus;
use App\Domain\Billing\States\BillingDocumentType;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Database\Factories\BillingDocumentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string|null $number
 * @property BillingDocumentType|string $type
 * @property BillingDocumentStatus|string $status
 * @property array<string, mixed>|null $customer_snapshot
 * @property array<string, mixed>|null $vehicle_snapshot
 * @property array<string, mixed>|null $totals
 * @property Carbon|null $issue_date
 * @property Carbon|null $service_date
 * @property Carbon|null $due_date
 * @property Carbon|null $valid_until
 * @property Carbon|null $finalized_at
 * @property Carbon|null $sent_at
 * @property string|null $integrity_hash
 */
class BillingDocument extends Model
{
    /** @use HasFactory<BillingDocumentFactory> */
    use BelongsToCompany, HasFactory, HasUuidV7;

    protected $fillable = [
        'type',
        'number',
        'status',
        'customer_id',
        'vehicle_id',
        'work_order_id',
        'related_document_id',
        'customer_snapshot',
        'vehicle_snapshot',
        'issue_date',
        'service_date',
        'due_date',
        'valid_until',
        'totals',
        'payment_terms',
        'footer_text',
        'dunning_level',
        'dunning_fee_cents',
        'pdf_media_id',
        'xml_media_id',
        'integrity_hash',
        'finalized_at',
        'finalized_by',
        'sent_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => BillingDocumentType::class,
            'status' => BillingDocumentStatus::class,
            'customer_snapshot' => 'array',
            'vehicle_snapshot' => 'array',
            'totals' => 'array',
            'issue_date' => 'date',
            'service_date' => 'date',
            'due_date' => 'date',
            'valid_until' => 'date',
            'finalized_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    public function isDraft(): bool
    {
        return $this->status === BillingDocumentStatus::Draft;
    }

    public function isFinalized(): bool
    {
        return ! $this->isDraft();
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /** @return BelongsTo<WorkOrder, $this> */
    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    /** @return BelongsTo<BillingDocument, $this> */
    public function relatedDocument(): BelongsTo
    {
        return $this->belongsTo(self::class, 'related_document_id');
    }

    /** @return BelongsTo<User, $this> */
    public function finalizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }

    /** @return HasMany<BillingDocumentItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(BillingDocumentItem::class, 'document_id')->orderBy('position');
    }

    /** @return HasMany<Payment, $this> */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'document_id')->orderByDesc('paid_at');
    }

    /** @return HasMany<BillingDocumentFile, $this> */
    public function files(): HasMany
    {
        return $this->hasMany(BillingDocumentFile::class, 'document_id');
    }

    /** @return BelongsTo<BillingDocumentFile, $this> */
    public function pdfFile(): BelongsTo
    {
        return $this->belongsTo(BillingDocumentFile::class, 'pdf_media_id');
    }

    /** @return HasMany<BillingDocument, $this> */
    public function creditNotes(): HasMany
    {
        return $this->hasMany(self::class, 'related_document_id');
    }
}
