<?php

namespace App\Domain\WorkOrders\States;

enum WorkOrderStatus: string
{
    case Anfrage = 'anfrage';
    case TerminGeplant = 'termin_geplant';
    case FahrzeugAngenommen = 'fahrzeug_angenommen';
    case Diagnose = 'diagnose';
    case KvaVersendet = 'kva_versendet';
    case FreigabeErhalten = 'freigabe_erhalten';
    case InArbeit = 'in_arbeit';
    case Qualitaetskontrolle = 'qualitaetskontrolle';
    case FertigZurAbholung = 'fertig_zur_abholung';
    case Abgeschlossen = 'abgeschlossen';
    case Storniert = 'storniert';
    case Abgelehnt = 'abgelehnt';

    public function label(): string
    {
        return match ($this) {
            self::Anfrage => 'Anfrage',
            self::TerminGeplant => 'Termin',
            self::FahrzeugAngenommen => 'Angenommen',
            self::Diagnose => 'Diagnose',
            self::KvaVersendet => 'KVA wartet',
            self::FreigabeErhalten => 'Freigabe',
            self::InArbeit => 'In Arbeit',
            self::Qualitaetskontrolle => 'QS',
            self::FertigZurAbholung => 'Fertig',
            self::Abgeschlossen => 'Abgeschlossen',
            self::Storniert => 'Storniert',
            self::Abgelehnt => 'Abgelehnt',
        };
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Abgeschlossen, self::Storniert, self::Abgelehnt], true);
    }

    public function happyPathIndex(): int
    {
        return match ($this) {
            self::Anfrage => 0,
            self::TerminGeplant => 1,
            self::FahrzeugAngenommen => 2,
            self::Diagnose => 3,
            self::KvaVersendet => 4,
            self::FreigabeErhalten => 5,
            self::InArbeit => 6,
            self::Qualitaetskontrolle => 7,
            self::FertigZurAbholung => 8,
            self::Abgeschlossen => 9,
            default => -1,
        };
    }

    public function canTransitionTo(self $to): bool
    {
        if ($this === $to || $this->isTerminal()) {
            return false;
        }

        if ($to === self::Storniert) {
            return true;
        }

        if ($to === self::Abgelehnt) {
            return in_array($this, [self::KvaVersendet, self::FreigabeErhalten], true);
        }

        $fromIndex = $this->happyPathIndex();
        $toIndex = $to->happyPathIndex();

        if ($fromIndex < 0 || $toIndex < 0) {
            return false;
        }

        return $toIndex > $fromIndex;
    }

    /**
     * @return list<array{0: string, 1: string}>
     */
    public static function legalTransitions(): array
    {
        $transitions = [];

        foreach (self::cases() as $from) {
            foreach (self::cases() as $to) {
                if ($from->canTransitionTo($to)) {
                    $transitions[] = [$from->value, $to->value];
                }
            }
        }

        return $transitions;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $status): string => $status->value, self::cases());
    }

    /**
     * @return list<string>
     */
    public function allowedNextStatuses(): array
    {
        return array_values(array_map(
            static fn (self $status): string => $status->value,
            array_filter(
                self::cases(),
                fn (self $to): bool => $this->canTransitionTo($to),
            ),
        ));
    }
}
