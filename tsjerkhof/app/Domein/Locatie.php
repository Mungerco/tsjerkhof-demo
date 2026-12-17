<?php

namespace App\Domein;

use App\Models\Plek;

final class Locatie
{
    public static function tekst(Plek $plek): string
    {
        if ($plek->soort === 'urnvak') {
            return "Urnwand {$plek->rij}, vak {$plek->nummer}";
        }
        $zijde = $plek->zijde === 'N' ? 'Noordzijde' : 'Zuidzijde';
        $kind = $plek->soort === 'kindergraf' ? ' (kindergraf)' : '';

        return "{$zijde}, rij {$plek->rij}, graf {$plek->nummer}{$kind}";
    }
}
