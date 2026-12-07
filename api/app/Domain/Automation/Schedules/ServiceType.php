<?php

namespace App\Domain\Automation\Schedules;

enum ServiceType: string
{
    case OilChange = 'oil_change';
    case Inspection = 'inspection';
    case HuAu = 'hu_au';
    case BrakeService = 'brake_service';
    case BrakeFluid = 'brake_fluid';
    case TireChange = 'tire_change';
    case TireStorageSwap = 'tire_storage_swap';
    case Battery = 'battery';
    case AcService = 'ac_service';
    case Wash = 'wash';

    public function label(): string
    {
        return match ($this) {
            self::OilChange => 'Ölwechsel',
            self::Inspection => 'Inspektion',
            self::HuAu => 'HU/AU',
            self::BrakeService => 'Bremsenservice',
            self::BrakeFluid => 'Bremsflüssigkeit',
            self::TireChange => 'Reifenwechsel',
            self::TireStorageSwap => 'Reifeneinlagerung',
            self::Battery => 'Batterie',
            self::AcService => 'Klimaanlage',
            self::Wash => 'Waschservice',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $type): string => $type->value, self::cases());
    }
}
