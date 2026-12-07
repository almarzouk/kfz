<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Database\Factories\InspectionReportFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $status
 * @property int|null $mileage_km
 * @property int|null $fuel_level
 * @property array<int, string>|null $warning_lights
 * @property array<int, array<string, mixed>> $damages
 * @property array<string, mixed> $checklist
 * @property bool|null $valuables_confirmed
 * @property array<string, mixed>|null $loaner
 * @property string|null $wishes
 * @property string|null $signature_document_id
 * @property string|null $pdf_document_id
 * @property Carbon|null $signed_at
 * @property Carbon|null $completed_at
 */
class InspectionReport extends Model
{
    /** @use HasFactory<InspectionReportFactory> */
    use BelongsToCompany, HasFactory, HasUuidV7;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_COMPLETED = 'completed';

    protected $fillable = [
        'work_order_id',
        'vehicle_id',
        'customer_id',
        'performed_by',
        'status',
        'mileage_km',
        'fuel_level',
        'warning_lights',
        'damages',
        'checklist',
        'valuables_confirmed',
        'loaner',
        'wishes',
        'signature_document_id',
        'pdf_document_id',
        'signed_at',
        'completed_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'warning_lights' => 'array',
            'damages' => 'array',
            'checklist' => 'array',
            'loaner' => 'array',
            'valuables_confirmed' => 'boolean',
            'signed_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    /** @return BelongsTo<WorkOrder, $this> */
    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /** @return BelongsTo<Customer, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** @return BelongsTo<User, $this> */
    public function performer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by');
    }
}
