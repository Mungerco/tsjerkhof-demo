<?php

namespace App\Acties;

use App\Domein\Tarieven;
use App\Models\Grafrecht;
use App\Models\Nota;
use App\Models\Organisatie;
use App\Models\Overledene;
use App\Models\Plek;
use App\Models\Rechthebbende;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** Geeft een vrije plek uit: nieuw grafrecht, rechthebbende, eventueel overledene en een eenmalige nota voor de uitgifte. */
class GrafUitgeven
{
    /**
     * @param  array{naam:string, adres?:string|null, postcode?:string|null, plaats?:string|null, email?:string|null, telefoon?:string|null}  $rechthebbende
     * @param  array{naam:string, geboren?:string|null, overleden?:string|null, bijgezet?:string|null}|null  $overledene
     */
    public function __invoke(Plek $plek, CarbonImmutable $begin, CarbonImmutable $eind, array $rechthebbende, ?array $overledene): Grafrecht
    {
        Gate::authorize('uitgeven', $plek);
        $rechthebbende = Validator::make($rechthebbende, Regels::rechthebbende())->validate();
        if ($overledene !== null) {
            $overledene = Validator::make($overledene, Regels::overledene())->validate();
        }
        /** @var Organisatie $organisatie */
        $organisatie = $plek->organisatie;
        if ($plek->soort !== 'urnvak') {
            $organisatie->termijnen()->controleerUitgifte($begin, $eind);
        } elseif ($eind->lte($begin)) {
            throw ValidationException::withMessages(['eind' => 'De einddatum moet na de begindatum liggen']);
        }

        return DB::transaction(function () use ($plek, $begin, $eind, $rechthebbende, $overledene, $organisatie) {
            $plek = Plek::whereKey($plek->id)->lockForUpdate()->firstOrFail();
            if ($plek->lopendRecht()->exists()) {
                throw ValidationException::withMessages(['plek' => 'Deze plek is net uitgegeven']);
            }
            if ($plek->niet_uitgeven || $plek->vervallen) {
                throw ValidationException::withMessages(['plek' => 'Deze plek wordt niet uitgegeven']);
            }

            $persoon = Rechthebbende::create($rechthebbende + ['organisatie_id' => $plek->organisatie_id]);
            $recht = Grafrecht::create([
                'organisatie_id' => $plek->organisatie_id, 'plek_id' => $plek->id, 'rechthebbende_id' => $persoon->id,
                'begin' => $begin, 'eind' => $eind, 'lopend' => true, 'overeenkomst' => false,
            ]);
            if ($overledene !== null) {
                Overledene::create($overledene + ['organisatie_id' => $plek->organisatie_id, 'plek_id' => $plek->id]);
            }
            if ($plek->soort !== 'urnvak') {
                $bedrag = $organisatie->tarieven()->op('uitgifte', $begin->year);
                if ($plek->soort === 'kindergraf') {
                    $bedrag = $organisatie->termijnen()->kind($bedrag);
                }
                $nota = Nota::create(['organisatie_id' => $plek->organisatie_id, 'grafrecht_id' => $recht->id, 'soort' => 'eenmalig',
                    'jaar' => $begin->year, 'status' => 'concept', 'datum' => CarbonImmutable::today()]);
                $nota->regels()->create(['omschrijving' => Tarieven::NAMEN['uitgifte']." {$plek->code}", 'bedrag' => $bedrag]);
            }

            return $recht;
        });
    }
}
