<?php

namespace App\Acties;

/** Validatieregels die meerdere acties delen. */
final class Regels
{
    /** @return array<string, list<string>> */
    public static function rechthebbende(): array
    {
        return [
            'naam' => ['required', 'string', 'max:255'],
            'adres' => ['nullable', 'string', 'max:255'],
            'postcode' => ['nullable', 'string', 'max:10'],
            'plaats' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'telefoon' => ['nullable', 'string', 'max:30'],
        ];
    }

    /** @return array<string, list<string>> */
    public static function overledene(): array
    {
        return [
            'naam' => ['required', 'string', 'max:255'],
            'geboren' => ['nullable', 'date'],
            'overleden' => ['nullable', 'date'],
            'bijgezet' => ['nullable', 'date'],
        ];
    }
}
