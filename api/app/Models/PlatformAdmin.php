<?php

namespace App\Models;

use App\Models\Concerns\HasUuidV7;
use Database\Factories\PlatformAdminFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Carbon;

/**
 * Platform operator account (guard `platform`). Not tenant-scoped.
 *
 * @property string $id
 * @property string $name
 * @property string $email
 * @property bool $is_demo
 * @property Carbon|null $last_login_at
 */
class PlatformAdmin extends Authenticatable
{
    /** @use HasFactory<PlatformAdminFactory> */
    use HasFactory, HasUuidV7;

    protected $fillable = [
        'name',
        'email',
        'password',
        'is_demo',
        'last_login_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_demo' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }
}
