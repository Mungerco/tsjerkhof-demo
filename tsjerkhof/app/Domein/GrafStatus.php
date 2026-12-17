<?php

namespace App\Domein;

enum GrafStatus: string
{
    case Vrij = 'vrij';
    case Actief = 'actief';
    case LooptAf = 'loopt-af';
    case Verlopen = 'verlopen';
    case Vervallen = 'vervallen';

    public function label(): string
    {
        return match ($this) {
            self::Vrij => 'Vrij',
            self::Actief => 'Actief',
            self::LooptAf => 'Loopt af',
            self::Verlopen => 'Verlopen',
            self::Vervallen => 'Vervallen',
        };
    }

    /** Kleur zoals in de demo (vulling van het vak op de plattegrond). */
    public function kleur(): string
    {
        return match ($this) {
            self::Vrij => '#e8edf3',
            self::Actief => '#2f7d5b',
            self::LooptAf => '#d49a1f',
            self::Verlopen => '#b8433a',
            self::Vervallen => '#6b7280',
        };
    }
}
