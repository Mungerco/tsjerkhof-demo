<?php

namespace Database\Seeders;

use App\Domein\Jaarregels;
use App\Models\Grafrecht;
use App\Models\Organisatie;
use App\Models\Plek;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Fictieve dossiers voor Easterein, zoals in de demo. Alleen voor lokaal en test: nooit in productie draaien.
 * Vervangt bij elke run alle dossiers van Easterein.
 */
class DemoDossiersSeeder extends Seeder
{
    private const MANNEN = ['Sjoerd', 'Jan', 'Pieter', 'Hendrik', 'Auke', 'Wiebe', 'Jelle', 'Tjeerd', 'Douwe', 'Klaas', 'Sietse', 'Hidde', 'Gerrit', 'Rinse', 'Jouke', 'Folkert', 'Harmen', 'Bauke'];

    private const VROUWEN = ['Anke', 'Jânke', 'Tjitske', 'Grietje', 'Sjoukje', 'Akke', 'Baukje', 'Hiltje', 'Trijntje', 'Aaltje', 'Geertje', 'Wytske', 'Antje', 'Jeltje', 'Fokje', 'Romkje'];

    private const ACHTER = ['de Vries', 'Hoekstra', 'Bosma', 'Dijkstra', 'Visser', 'Bouma', 'de Jong', 'Wiersma', 'Postma', 'Hofstra', 'Sikkema', 'Terpstra', 'Kingma', 'Bergsma', 'Zijlstra', 'Haitsma', 'Tolsma', 'Feenstra', 'Yntema', 'Brouwer', 'van der Meer', 'Holtrop'];

    private const STRATEN = ['Tsjerkestrjitte', 'Mûnewei', 'Skilwei', 'Buorren', 'Wâldwei', 'Sânwei', 'Hegedyk', 'Stasjonsstrjitte'];

    private const PLAATSEN = [['Easterein', '8735'], ['Easterein', '8735'], ['Easterein', '8735'], ['Wommels', '8731'], ['Itens', '8736'], ['Sneek', '8601'], ['Leeuwarden', '8911'], ['Bolsward', '8701']];

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('Demodossiers worden niet in productie aangemaakt.');

            return;
        }
        $org = Organisatie::where('slug', 'easterein')->firstOrFail();
        $vandaag = CarbonImmutable::today();
        mt_srand(20261217);

        DB::transaction(function () use ($org, $vandaag) {
            foreach (['notities', 'afkopen', 'overledenen', 'grafrechten', 'rechthebbenden'] as $tabel) {
                DB::table($tabel)->where('organisatie_id', $org->id)->delete();
            }
            DB::table('plekken')->where('organisatie_id', $org->id)->update(['zerk' => false, 'vervallen' => false, 'monument_type' => null, 'materiaal' => null, 'staat' => null]);

            $plekken = Plek::withoutGlobalScopes()->where('organisatie_id', $org->id)->orderBy('id')->get();
            foreach ($plekken as $plek) {
                $this->dossier($org, $plek, $vandaag);
            }
        });
    }

    private function dossier(Organisatie $org, Plek $plek, CarbonImmutable $vandaag): void
    {
        $urn = $plek->soort === 'urnvak';
        if ($this->kans($urn ? 0.6 : 0.2)) {
            return;
        }
        $k = $this->kans(1.0, true);
        $eind = $k < 0.07 ? $vandaag->subDays(mt_rand(1, 900)) : ($k < 0.17 ? $vandaag->addDays(mt_rand(0, 360)) : $vandaag->addDays(mt_rand(400, 10000)));
        $jaren = $urn ? $this->kies([10, 20]) : $this->kies([25, 30]) + ($this->kans(0.3) ? $this->kies([10, 20, 30]) : 0);
        $begin = $eind->subYears($jaren);
        $achter = $this->kies(self::ACHTER);
        $man = $this->kans(0.5);
        $nu = now();

        $rechthebbendeId = null;
        if ($this->kans(0.95)) {
            [$plaats, $pc] = $this->kies(self::PLAATSEN);
            $naam = $this->kies($this->kans(0.5) ? self::MANNEN : self::VROUWEN).' '.($this->kans(0.75) ? $achter : $this->kies(self::ACHTER));
            $rechthebbendeId = DB::table('rechthebbenden')->insertGetId([
                'organisatie_id' => $org->id, 'naam' => $naam,
                'adres' => $this->kans(0.06) ? null : $this->kies(self::STRATEN).' '.mt_rand(1, 60),
                'postcode' => $pc.' '.chr(65 + mt_rand(0, 9)).chr(65 + mt_rand(0, 22)), 'plaats' => $plaats,
                'email' => strtolower(explode(' ', $naam)[0]).'@voorbeeld.nl', 'telefoon' => '0515-555 '.mt_rand(100, 999),
                'created_at' => $nu, 'updated_at' => $nu,
            ]);
        }
        $rechtId = DB::table('grafrechten')->insertGetId([
            'organisatie_id' => $org->id, 'plek_id' => $plek->id, 'rechthebbende_id' => $rechthebbendeId,
            'begin' => $begin->toDateString(), 'eind' => $eind->toDateString(), 'lopend' => true, 'lopend_plek_id' => $plek->id,
            'vervallen' => false, 'overeenkomst' => $this->kans(0.92), 'created_at' => $nu, 'updated_at' => $nu,
        ]);

        $overleden = $begin->subDays(mt_rand(3, 7));
        $leeftijd = $plek->soort === 'kindergraf' ? mt_rand(0, 11) : mt_rand(58, 96);
        DB::table('overledenen')->insert([
            'organisatie_id' => $org->id, 'plek_id' => $plek->id,
            'naam' => $this->kies($man ? self::MANNEN : self::VROUWEN).' '.$achter,
            'geboren' => $overleden->subYears($leeftijd)->subDays(mt_rand(1, 300))->toDateString(),
            'overleden' => $overleden->toDateString(), 'bijgezet' => $begin->toDateString(), 'created_at' => $nu, 'updated_at' => $nu,
        ]);

        $zerk = ! $urn && $this->kans(0.8);
        DB::table('plekken')->where('id', $plek->id)->update([
            'zerk' => $zerk,
            'monument_type' => $urn ? 'Afsluitplaat' : ($zerk ? $this->kies(['Staande steen', 'Staande steen', 'Liggende zerk']) : null),
            'materiaal' => $urn ? $this->kies(['Graniet', 'Hardsteen']) : ($zerk ? $this->kies(['Graniet', 'Hardsteen', 'Marmer', 'Zandsteen']) : null),
            'staat' => ($urn || $zerk) ? $this->kies(['Goed', 'Goed', 'Goed', 'Matig', 'Slecht']) : null,
        ]);
        if (! $urn && $this->kans(0.1)) {
            DB::table('afkopen')->insert(['organisatie_id' => $org->id, 'plek_id' => $plek->id, 'soort' => 'onderhoud',
                'bedrag' => 54000, 'ontvangen_op' => $vandaag->subYears(5)->toDateString(), 'ingangsjaar' => $vandaag->year - 5,
                'looptijd' => 20, 'created_at' => $nu, 'updated_at' => $nu]);
        }

        // Betalingen van de afgelopen jaren als betaalde jaarnota's.
        $plek->refresh()->load('afkopen');
        $recht = Grafrecht::withoutGlobalScopes()->findOrFail($rechtId);
        $betaaldTm = null;
        for ($jaar = max($begin->year, $vandaag->year - 4); $jaar <= min($eind->year, $vandaag->year); $jaar++) {
            if ($jaar === $vandaag->year && $this->kans(0.1)) {
                continue;
            }
            $regels = Jaarregels::voor($plek, $recht, $jaar, $org->tarieven(), $org->termijnen());
            if ($regels === []) {
                continue;
            }
            $datum = sprintf('%d-03-%02d', $jaar, mt_rand(1, 28));
            $notaId = DB::table('notas')->insertGetId(['organisatie_id' => $org->id, 'grafrecht_id' => $rechtId, 'soort' => 'jaarlijks',
                'jaar' => $jaar, 'status' => 'betaald', 'datum' => $datum, 'betaald_op' => $datum, 'created_at' => $nu, 'updated_at' => $nu]);
            DB::table('nota_regels')->insert(array_map(fn ($r) => $r + ['nota_id' => $notaId, 'created_at' => $nu, 'updated_at' => $nu], $regels));
            $betaaldTm = $jaar;
        }
        DB::table('grafrechten')->where('id', $rechtId)->update(['betaald_tm' => $betaaldTm]);
    }

    private function kans(float $p, bool $getal = false): float|bool
    {
        $r = mt_rand() / mt_getrandmax();

        return $getal ? $r : $r < $p;
    }

    /**
     * @template T
     *
     * @param  list<T>  $lijst
     * @return T
     */
    private function kies(array $lijst): mixed
    {
        return $lijst[mt_rand(0, count($lijst) - 1)];
    }
}
