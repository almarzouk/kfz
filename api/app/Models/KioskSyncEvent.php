<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KioskSyncEvent extends Model
{
    use BelongsToCompany, HasUuidV7;

    public $timestamps = true;

    protected $fillable = [
        'station_id',
        'client_event_id',
        'time_entry_id',
    ];

    /** @return BelongsTo<KioskStation, $this> */
    public function station(): BelongsTo
    {
        return $this->belongsTo(KioskStation::class, 'station_id');
    }

    /** @return BelongsTo<TimeEntry, $this> */
    public function timeEntry(): BelongsTo
    {
        return $this->belongsTo(TimeEntry::class);
    }
}
