<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Database\Factories\EmployeeProfileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $first_name
 * @property string $last_name
 * @property bool $active
 * @property string|null $badge_token
 * @property string|null $kiosk_pin_hash
 * @property Carbon|null $employment_start
 */
class EmployeeProfile extends Model
{
    /** @use HasFactory<EmployeeProfileFactory> */
    use BelongsToCompany, HasFactory, HasUuidV7;

    protected $fillable = [
        'user_id',
        'first_name',
        'last_name',
        'phone',
        'address',
        'employment_start',
        'weekly_hours',
        'hourly_cost_cents',
        'hourly_bill_cents',
        'kiosk_pin_hash',
        'badge_token',
        'color',
        'active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'address' => 'array',
            'employment_start' => 'date',
            'weekly_hours' => 'decimal:1',
            'active' => 'boolean',
        ];
    }

    public function displayName(): string
    {
        return trim("{$this->first_name} {$this->last_name}");
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<EmployeeQualification, $this> */
    public function qualifications(): HasMany
    {
        return $this->hasMany(EmployeeQualification::class, 'employee_id');
    }

    /** @return HasMany<Availability, $this> */
    public function availabilities(): HasMany
    {
        return $this->hasMany(Availability::class, 'employee_id');
    }

    /** @return HasMany<TimeEntry, $this> */
    public function timeEntries(): HasMany
    {
        return $this->hasMany(TimeEntry::class, 'employee_id');
    }
}
