<?php

namespace App\Support\Audit;

use Illuminate\Database\Eloquent\Model;

final class AuditDiff
{
    /**
     * @param  list<string>  $maskedAttributes
     * @return array{before: array<string, mixed>, after: array<string, mixed>}|null
     */
    public static function fromModelChange(
        Model $model,
        string $action,
        array $maskedAttributes = [],
    ): ?array {
        if ($action === 'created') {
            return [
                'before' => [],
                'after' => self::maskAttributes($model->getAttributes(), $maskedAttributes),
            ];
        }

        if ($action === 'deleted') {
            return [
                'before' => self::maskAttributes($model->getOriginal(), $maskedAttributes),
                'after' => [],
            ];
        }

        $before = [];
        $after = [];

        foreach ($model->getChanges() as $attribute => $value) {
            if (in_array($attribute, ['updated_at', 'created_at'], true)) {
                continue;
            }

            $before[$attribute] = self::maskValue($attribute, $model->getOriginal($attribute), $maskedAttributes);
            $after[$attribute] = self::maskValue($attribute, $value, $maskedAttributes);
        }

        if ($before === []) {
            return null;
        }

        return compact('before', 'after');
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<string>  $maskedAttributes
     * @return array<string, mixed>
     */
    private static function maskAttributes(array $attributes, array $maskedAttributes): array
    {
        $masked = [];

        foreach ($attributes as $attribute => $value) {
            $masked[$attribute] = self::maskValue($attribute, $value, $maskedAttributes);
        }

        return $masked;
    }

    /** @param  list<string>  $maskedAttributes */
    private static function maskValue(string $attribute, mixed $value, array $maskedAttributes): mixed
    {
        if (in_array($attribute, $maskedAttributes, true)) {
            return '[masked]';
        }

        return $value;
    }
}
