<?php

namespace App\Support\Observability;

final class ValidateProductionConfiguration
{
    public function __invoke(): void
    {
        /** @var list<array{key: string, label: string, config_key: string, invalid: list<mixed>, requires: list<string>}> $channels */
        $channels = config('observability.critical_channels', []);

        foreach ($channels as $channel) {
            $value = config($channel['config_key']);

            if ($this->isInvalid($value, $channel['invalid'])) {
                throw new ProductionChannelMisconfigured($channel['label'], $channel['config_key']);
            }

            foreach ($channel['requires'] as $requiredKey) {
                if ($this->isEmpty(config($requiredKey))) {
                    throw new ProductionChannelMisconfigured($channel['label'], $requiredKey);
                }
            }
        }
    }

    /**
     * @param  list<mixed>  $invalid
     */
    private function isInvalid(mixed $value, array $invalid): bool
    {
        if (in_array($value, $invalid, true)) {
            return true;
        }

        return in_array(true, $invalid, true) && filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    private function isEmpty(mixed $value): bool
    {
        return $value === null || $value === '';
    }
}
