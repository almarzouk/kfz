<?php

namespace App\Domain\Automation\Support;

use App\Models\Customer;

final class ConditionEvaluator
{
    /**
     * @param  array<int, array<string, mixed>>  $conditions
     */
    public function passes(array $conditions, AutomationSubjectContext $context): bool
    {
        foreach ($conditions as $condition) {
            if (! $this->passesOne($condition, $context)) {
                return false;
            }
        }

        return true;
    }

    /** @param array<string, mixed> $condition */
    private function passesOne(array $condition, AutomationSubjectContext $context): bool
    {
        $field = (string) ($condition['field'] ?? '');
        $op = (string) ($condition['op'] ?? 'eq');
        $value = $condition['value'] ?? null;

        return match ($field) {
            'vehicle.status' => $this->compare($context->vehicle?->status, $op, $value),
            'customer.reachable_via' => $this->reachableVia($context->customer, $op, $value),
            default => true,
        };
    }

    private function compare(mixed $actual, string $op, mixed $expected): bool
    {
        return match ($op) {
            'eq' => $actual === $expected,
            'neq' => $actual !== $expected,
            default => true,
        };
    }

    /** @param array<int, string>|string $channels */
    private function reachableVia(?Customer $customer, string $op, mixed $channels): bool
    {
        if ($customer === null) {
            return true;
        }

        if ($op !== 'any' || ! is_array($channels)) {
            return true;
        }

        foreach ($channels as $channel) {
            if ($channel === 'email' && filled($customer->email)) {
                return true;
            }

            if ($channel === 'sms' && filled($customer->mobile ?? $customer->phone)) {
                return true;
            }
        }

        return false;
    }
}
