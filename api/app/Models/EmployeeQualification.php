<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Database\Factories\EmployeeQualificationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property string $type
 * @property string $label
 * @property Carbon|null $issued_at
 * @property Carbon|null $expires_at
 */
class EmployeeQualification extends Model
{
    /** @use HasFactory<EmployeeQualificationFactory> */
    use BelongsToCompany, HasFactory, HasUuidV7;

    protected $fillable = [
        'employee_id',
        'type',
        'label',
        'issued_at',
        'expires_at',
        'document_media_id',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'issued_at' => 'date',
            'expires_at' => 'date',
        ];
    }

    public function daysUntilExpiry(): ?int
    {
        if ($this->expires_at === null) {
            return null;
        }

        return (int) now()->startOfDay()->diffInDays($this->expires_at, false);
    }

    /** @return BelongsTo<EmployeeProfile, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(EmployeeProfile::class, 'employee_id');
    }
}
