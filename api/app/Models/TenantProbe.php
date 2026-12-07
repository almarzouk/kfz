<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Database\Factories\TenantProbeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TenantProbe extends BaseModel
{
    /** @use HasFactory<TenantProbeFactory> */
    use BelongsToCompany, HasFactory;

    protected $fillable = [
        'company_id',
        'label',
    ];
}
