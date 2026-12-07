<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $service_type
 * @property Carbon $performed_at
 * @property int|null $mileage_km
 * @property array<string, mixed>|null $details
 * @property string $source
 */
class ServiceRecord extends Model
{
    use BelongsToCompany, HasUuidV7;

    public const UPDATED_AT = null;

    public const SOURCE_WORK_ORDER = 'work_order';

    public const SOURCE_MANUAL = 'manual';

    public const SOURCE_IMPORT = 'import';

    protected $fillable = [
        'vehicle_id',
        'customer_id',
        'service_type',
        'performed_at',
        'mileage_km',
        'details',
        'work_order_id',
        'invoice_id',
        'source',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'performed_at' => 'date',
            'details' => 'array',
        ];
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

    /** @return BelongsTo<WorkOrder, $this> */
    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class);
    }

    /** @return BelongsTo<BillingDocument, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(BillingDocument::class, 'invoice_id');
    }
}
