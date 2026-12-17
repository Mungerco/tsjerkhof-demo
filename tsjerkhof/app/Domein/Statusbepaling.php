<?php

namespace App\Domein;

use App\Models\Grafrecht;
use Carbon\CarbonImmutable;

final class Statusbepaling
{
    /** Status van een plek op basis van het lopende grafrecht; "loopt af" als het binnen een jaar eindigt. */
    public static function voor(?Grafrecht $recht, CarbonImmutable $vandaag, bool $vervallen = false): GrafStatus
    {
        if ($recht === null) {
            return $vervallen ? GrafStatus::Vervallen : GrafStatus::Vrij;
        }
        $eind = CarbonImmutable::parse($recht->eind)->startOfDay();
        $vandaag = $vandaag->startOfDay();
        if ($eind->lt($vandaag)) {
            return GrafStatus::Verlopen;
        }
        if ($eind->lte($vandaag->addDays(365))) {
            return GrafStatus::LooptAf;
        }

        return GrafStatus::Actief;
    }
}
