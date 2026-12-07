<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class UsageMetric extends Model
{
    use BelongsToCompany;

    public $timestamps = false;

    public $incrementing = false;

    protected $fillable = [
        'company_id',
        'day',
        'metric',
        'value',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'day' => 'date',
            'value' => 'integer',
        ];
    }

    protected function setKeysForSaveQuery($query)
    {
        $query->where('company_id', $this->getAttribute('company_id'))
            ->where('day', $this->getAttribute('day'))
            ->where('metric', $this->getAttribute('metric'));

        return $query;
    }
}
