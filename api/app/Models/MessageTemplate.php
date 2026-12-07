<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Models\Concerns\HasUuidV7;
use Illuminate\Database\Eloquent\Model;

/**
 * @property string $key
 * @property string $channel
 * @property string|null $subject
 * @property string $body
 * @property bool $is_recipe_default
 */
class MessageTemplate extends Model
{
    use BelongsToCompany, HasUuidV7;

    protected $fillable = [
        'key',
        'channel',
        'subject',
        'body',
        'is_recipe_default',
        'updated_by',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_recipe_default' => 'boolean',
        ];
    }
}
