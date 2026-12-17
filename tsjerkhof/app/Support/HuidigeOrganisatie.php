<?php

namespace App\Support;

use App\Models\Organisatie;

/** De organisatie uit het adres (/{slug}) en de rol van de ingelogde gebruiker daarin; per request gezet door middleware. */
class HuidigeOrganisatie
{
    private ?Organisatie $organisatie = null;

    private ?string $rol = null;

    public function zet(Organisatie $organisatie, string $rol): void
    {
        $this->organisatie = $organisatie;
        $this->rol = $rol;
    }

    public function wis(): void
    {
        $this->organisatie = null;
        $this->rol = null;
    }

    public function id(): ?int
    {
        return $this->organisatie?->id;
    }

    public function get(): ?Organisatie
    {
        return $this->organisatie;
    }

    /** beheerder | meelezer | platform */
    public function rol(): ?string
    {
        return $this->rol;
    }

    public function isBeheerder(): bool
    {
        return $this->rol === 'beheerder';
    }
}
