<?php

namespace App\Domein;

use App\Models\Afkoop;
use App\Models\Grafrecht;
use App\Models\Plek;
use Carbon\CarbonImmutable;

final class Jaarregels
{
    /**
     * Wat een plek in een jaar aan onderhoud (of urnhuur) verschuldigd is, per regel.
     *
     * @return list<array{omschrijving:string,bedrag:int}>
     */
    public static function voor(Plek $plek, ?Grafrecht $recht, int $jaar, Tarieven $t, Termijnen $m): array
    {
        if ($recht === null
            || CarbonImmutable::parse($recht->begin)->year > $jaar
            || CarbonImmutable::parse($recht->eind)->year < $jaar) {
            return [];
        }
        if (self::afgekocht($plek, $jaar)) {
            return [];
        }
        if ($plek->soort === 'urnvak') {
            return [['omschrijving' => "Huur urnvak {$jaar}", 'bedrag' => $t->op('urnPerJaar', $jaar)]];
        }
        $bedrag = fn (int $c) => $plek->soort === 'kindergraf' ? $m->kind($c) : $c;
        $regels = [['omschrijving' => "Onderhoud graf {$jaar}", 'bedrag' => $bedrag($t->op('onderhoudGraf', $jaar))]];
        if ($plek->zerk) {
            $regels[] = ['omschrijving' => "Onderhoud zerk {$jaar}", 'bedrag' => $bedrag($t->op('onderhoudZerk', $jaar))];
        }

        return $regels;
    }

    private static function afgekocht(Plek $plek, int $jaar): bool
    {
        return $plek->afkopen->contains(fn (Afkoop $a) => $a->soort === 'onderhoud'
            && $a->ingangsjaar <= $jaar && $jaar < $a->ingangsjaar + $a->looptijd);
    }
}
