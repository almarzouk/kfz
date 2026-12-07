<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Database\Factories\AvailabilityFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $kind
 * @property array<string, mixed>|null $pattern
 * @property Carbon $starts_on
 * @property Carbon $ends_on
 */
class Availability extends Model
{
    /** @use HasFactory<AvailabilityFactory> */
    use BelongsToCompany, HasFactory, HasUuidV7;

    protected $fillable = [
        'employee_id',
        'kind',
        'pattern',
        'starts_on',
        'ends_on',
        'approved_by',
        'note',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'pattern' => 'array',
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    public function isApproved(): bool
    {
        return $this->approved_by !== null;
    }

    /** @return BelongsTo<EmployeeProfile, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'employee_id');
    }

    /** @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
