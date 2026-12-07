<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Database\Factories\WorkshopResourceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkshopResource extends Model
{
    /** @use HasFactory<WorkshopResourceFactory> */
    use BelongsToCompany, HasFactory, HasUuidV7;

    protected $table = 'resources';

    protected $fillable = [
        'name',
        'kind',
        'capacity',
        'active',
        'sort',
    ];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'active' => 'boolean',
            'sort' => 'integer',
        ];
    }

    /** @return HasMany<Appointment, $this> */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class, 'resource_id');
    }
}
