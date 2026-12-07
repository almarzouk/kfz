<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Database\Factories\BookableServiceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $name
 * @property string|null $service_type
 * @property int $duration_minutes
 * @property int $buffer_minutes
 * @property int $lead_time_hours
 * @property string|null $resource_kind
 * @property int|null $price_display_cents
 * @property bool $active
 * @property int $sort
 */
class BookableService extends Model
{
    /** @use HasFactory<BookableServiceFactory> */
    use BelongsToCompany, HasFactory, HasUuidV7;

    protected $fillable = [
        'name',
        'service_type',
        'duration_minutes',
        'buffer_minutes',
        'lead_time_hours',
        'resource_kind',
        'price_display_cents',
        'active',
        'sort',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'duration_minutes' => 'integer',
            'buffer_minutes' => 'integer',
            'lead_time_hours' => 'integer',
            'price_display_cents' => 'integer',
            'active' => 'boolean',
            'sort' => 'integer',
        ];
    }
}
