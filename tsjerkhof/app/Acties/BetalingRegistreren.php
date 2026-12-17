<?php

namespace App\Acties;

use App\Domein\Jaarregels;
use App\Models\Grafrecht;
use App\Models\Nota;
use App\Models\Organisatie;
use App\Models\Plek;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Registreert de betaling van het jaarlijkse onderhoud (of de urnhuur) voor één jaar. */
class BetalingRegistreren
{
    public function __invoke(Grafrecht $recht, int $jaar): Nota
    {
        Gate::authorize('update', $recht);

        return DB::transaction(function () use ($recht, $jaar) {
            $nota = Nota::where('grafrecht_id', $recht->id)->where('soort', 'jaarlijks')->where('jaar', $jaar)->lockForUpdate()->first();
            if ($nota?->status === 'betaald') {
                throw ValidationException::withMessages(['jaar' => 'Dit jaar is al betaald']);
            }
            if ($nota === null) {
                /** @var Plek $plek */
                $plek = $recht->plek;
                /** @var Organisatie $organisatie */
                $organisatie = $recht->organisatie;
                $regels = Jaarregels::voor($plek, $recht, $jaar, $organisatie->tarieven(), $organisatie->termijnen());
                if ($regels === []) {
                    throw ValidationException::withMessages(['jaar' => 'Voor dit jaar is niets verschuldigd']);
                }
                $nota = Nota::create(['organisatie_id' => $recht->organisatie_id, 'grafrecht_id' => $recht->id, 'soort' => 'jaarlijks',
                    'jaar' => $jaar, 'status' => 'concept', 'datum' => CarbonImmutable::today()]);
                $nota->regels()->createMany($regels);
            }
            $nota->update(['status' => 'betaald', 'betaald_op' => CarbonImmutable::today()]);
            if ($recht->betaald_tm === null || $recht->betaald_tm < $jaar) {
                $recht->update(['betaald_tm' => $jaar]);
            }

            return $nota->load('regels');
        });
    }
}
