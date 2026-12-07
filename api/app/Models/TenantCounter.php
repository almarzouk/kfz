<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Database\Factories\TenantCounterFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TenantCounter extends BaseModel
{
    /** @use HasFactory<TenantCounterFactory> */
    use BelongsToCompany, HasFactory;

    protected $fillable = [
        'company_id',
        'counter_key',
        'value',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'value' => 'integer',
        ];
    }
}
