<?php

namespace App\Domain\Automation\Schedules;

final class DefaultServiceIntervals
{
    public const DEFAULT_KM_PER_DAY = 35.0;

    /**
     * @return array{interval_months: int|null, interval_km: int|null}
     */
    public static function for(ServiceType $type): array
    {
        return match ($type) {
            ServiceType::OilChange => ['interval_months' => 12, 'interval_km' => 15_000],
            ServiceType::Inspection => ['interval_months' => 12, 'interval_km' => 15_000],
            ServiceType::HuAu => ['interval_months' => 24, 'interval_km' => null],
            ServiceType::BrakeService => ['interval_months' => null, 'interval_km' => null],
            ServiceType::BrakeFluid => ['interval_months' => 24, 'interval_km' => null],
            ServiceType::TireChange => ['interval_months' => null, 'interval_km' => null],
            ServiceType::TireStorageSwap => ['interval_months' => 6, 'interval_km' => null],
            ServiceType::Battery => ['interval_months' => 48, 'interval_km' => null],
            ServiceType::AcService => ['interval_months' => 24, 'interval_km' => null],
            ServiceType::Wash => ['interval_months' => null, 'interval_km' => null],
        };
    }

    /**
     * Default keyword patterns matched against normalized item titles.
     *
     * @return list<array{0: string, 1: ServiceType}>
     */
    public static function titlePatterns(): array
    {
        return [
            ['ölwechsel', ServiceType::OilChange],
            ['öl wechsel', ServiceType::OilChange],
            ['motoröl', ServiceType::OilChange],
            ['inspektion', ServiceType::Inspection],
            ['service groß', ServiceType::Inspection],
            ['hu/au', ServiceType::HuAu],
            ['hauptuntersuchung', ServiceType::HuAu],
            ['bremsbelag', ServiceType::BrakeService],
            ['bremsen vorne', ServiceType::BrakeService],
            ['bremsen hinten', ServiceType::BrakeService],
            ['bremsflüssigkeit', ServiceType::BrakeFluid],
            ['reifenwechsel', ServiceType::TireChange],
            ['sommerreifen', ServiceType::TireChange],
            ['winterreifen', ServiceType::TireChange],
            ['reifeneinlagerung', ServiceType::TireStorageSwap],
            ['batterie', ServiceType::Battery],
            ['klimaanlage', ServiceType::AcService],
            ['klimaservice', ServiceType::AcService],
            ['wasch', ServiceType::Wash],
        ];
    }
}
