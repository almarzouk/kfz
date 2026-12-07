<?php

namespace App\Models;

use App\Models\Concerns\HasUuidV7;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Append-only audit trail. Updates and deletes are blocked at the model layer.
 *
 * @property array<string, mixed>|null $changes
 * @property Carbon|null $created_at
 */
class AuditLog extends Model
{
    use HasUuidV7;

    public $timestamps = false;

    protected $fillable = [
        'company_id',
        'actor_type',
        'actor_id',
        'impersonator_id',
        'action',
        'subject_type',
        'subject_id',
        'changes',
        'ip',
        'user_agent',
        'created_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'changes' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function save(array $options = []): bool
    {
        if ($this->exists) {
            return false;
        }

        return parent::save($options);
    }

    public function delete(): ?bool
    {
        return false;
    }

    public function forceDelete(): ?bool
    {
        return false;
    }
}
