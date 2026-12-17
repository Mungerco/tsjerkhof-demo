<?php

namespace App\Acties;

use App\Models\Grafrecht;
use App\Models\Notitie;
use App\Models\Organisatie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** Verlengt een grafrecht vanaf de huidige einddatum, binnen de termijnen van het reglement. */
class GrafrechtVerlengen
{
    public function __invoke(Grafrecht $recht, int $jaren): Grafrecht
    {
        Gate::authorize('update', $recht);
        /** @var Organisatie $organisatie */
        $organisatie = $recht->organisatie;
        $organisatie->termijnen()->controleerVerlenging($jaren);

        return DB::transaction(function () use ($recht, $jaren) {
            $oud = $recht->eind;
            $recht->update(['eind' => $oud->addYears($jaren), 'verlenging_status' => null]);
            Notitie::create(['organisatie_id' => $recht->organisatie_id, 'plek_id' => $recht->plek_id, 'user_id' => auth()->id(),
                'tekst' => "Grafrecht verlengd met {$jaren} jaar ({$oud->format('d-m-Y')} → {$recht->eind->format('d-m-Y')})"]);

            return $recht;
        });
    }
}
