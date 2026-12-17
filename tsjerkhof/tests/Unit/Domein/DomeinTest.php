<?php

namespace Tests\Unit\Domein;

use App\Domein\Geld;
use App\Domein\GrafStatus;
use App\Domein\Jaarregels;
use App\Domein\Locatie;
use App\Domein\Statusbepaling;
use App\Domein\Tarieven;
use App\Domein\Termijnen;
use App\Models\Afkoop;
use App\Models\Grafrecht;
use App\Models\Plek;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DomeinTest extends TestCase
{
    public const TARIEVEN = [
        'uitgifte' => [[2023, 17500], [2028, 19000], [2033, 21000], [2038, 22500], [2043, 25000], [2048, 27500], [2053, 30000]],
        'onderhoudGraf' => [[2023, 1800], [2028, 2250], [2033, 2750], [2038, 3000]],
        'onderhoudZerk' => [[2023, 1800], [2028, 2250], [2033, 2750], [2038, 3000]],
        'delven' => [[2023, 60000], [2028, 65000], [2033, 75000], [2038, 85000]],
        'plaatsingsrecht' => [[2023, 6000], [2028, 6750], [2033, 7500], [2038, 8250]],
        'urnPerJaar' => [[2023, 3200]],
    ];

    public const TERMIJNEN = ['uitgifteMin' => 25, 'uitgifteMax' => 30, 'verlengMin' => 10, 'verlengMax' => 30, 'kindPercentage' => 50];

    private function plek(array $a = []): Plek
    {
        $p = new Plek(array_merge(['code' => '12-07', 'zijde' => 'N', 'rij' => '12', 'nummer' => 7, 'soort' => 'graf', 'zerk' => false], $a));
        $p->setRelation('afkopen', collect());

        return $p;
    }

    private function recht(string $begin, string $eind): Grafrecht
    {
        return new Grafrecht(['begin' => $begin, 'eind' => $eind, 'lopend' => true]);
    }

    public function test_tarief_per_periode(): void
    {
        $t = Tarieven::fromArray(self::TARIEVEN);
        $this->assertSame(17500, $t->op('uitgifte', 2027));
        $this->assertSame(19000, $t->op('uitgifte', 2028));
        $this->assertSame(2750, $t->op('onderhoudGraf', 2033));
        $this->assertSame(0, $t->op('delven', 2020));
        $this->assertSame(0, $t->op('bestaatniet', 2030));
    }

    public function test_status_grenzen(): void
    {
        $v = CarbonImmutable::parse('2026-12-17');
        $this->assertSame(GrafStatus::Vrij, Statusbepaling::voor(null, $v));
        $this->assertSame(GrafStatus::Verlopen, Statusbepaling::voor($this->recht('2000-01-01', '2026-12-16'), $v));
        $this->assertSame(GrafStatus::LooptAf, Statusbepaling::voor($this->recht('2000-01-01', '2026-12-17'), $v));
        $this->assertSame(GrafStatus::LooptAf, Statusbepaling::voor($this->recht('2000-01-01', '2027-12-17'), $v));
        $this->assertSame(GrafStatus::Actief, Statusbepaling::voor($this->recht('2000-01-01', '2027-12-18'), $v));
        $this->assertSame(GrafStatus::Vervallen, Statusbepaling::voor(null, $v, vervallen: true));
        $this->assertSame('Loopt af', GrafStatus::LooptAf->label());
    }

    public function test_jaarregels_volwassen_kind_urn_en_zerk(): void
    {
        $t = Tarieven::fromArray(self::TARIEVEN);
        $m = Termijnen::fromArray(self::TERMIJNEN);
        $r = $this->recht('2000-01-01', '2040-01-01');

        $this->assertSame([['omschrijving' => 'Onderhoud graf 2027', 'bedrag' => 1800]], Jaarregels::voor($this->plek(), $r, 2027, $t, $m));
        $this->assertSame([1800, 1800], array_column(Jaarregels::voor($this->plek(['zerk' => true]), $r, 2027, $t, $m), 'bedrag'));
        $this->assertSame([900, 900], array_column(Jaarregels::voor($this->plek(['soort' => 'kindergraf', 'zerk' => true]), $r, 2027, $t, $m), 'bedrag'));
        $this->assertSame([['omschrijving' => 'Huur urnvak 2027', 'bedrag' => 3200]], Jaarregels::voor($this->plek(['soort' => 'urnvak', 'zijde' => 'U']), $r, 2027, $t, $m));
        $this->assertSame([2250], array_column(Jaarregels::voor($this->plek(), $r, 2028, $t, $m), 'bedrag'));
    }

    public function test_jaarregels_buiten_recht_en_bij_afkoop(): void
    {
        $t = Tarieven::fromArray(self::TARIEVEN);
        $m = Termijnen::fromArray(self::TERMIJNEN);
        $r = $this->recht('2000-01-01', '2027-03-01');
        $this->assertCount(1, Jaarregels::voor($this->plek(), $r, 2027, $t, $m));
        $this->assertSame([], Jaarregels::voor($this->plek(), $r, 2028, $t, $m));
        $this->assertSame([], Jaarregels::voor($this->plek(), null, 2027, $t, $m));

        $p = $this->plek();
        $p->setRelation('afkopen', collect([new Afkoop(['soort' => 'onderhoud', 'ingangsjaar' => 2020, 'looptijd' => 10])]));
        $lang = $this->recht('2000-01-01', '2050-01-01');
        $this->assertSame([], Jaarregels::voor($p, $lang, 2029, $t, $m));
        $this->assertCount(1, Jaarregels::voor($p, $lang, 2030, $t, $m));
    }

    public function test_termijnen(): void
    {
        $m = Termijnen::fromArray(self::TERMIJNEN);
        $m->controleerVerlenging(20);
        $m->controleerUitgifte(CarbonImmutable::parse('2027-01-01'), CarbonImmutable::parse('2057-01-01'));
        try {
            $m->controleerVerlenging(5);
            $this->fail('geen fout');
        } catch (ValidationException $e) {
            $this->assertSame('Verlenging moet tussen 10 en 30 jaar liggen', $e->getMessage());
        }
        try {
            $m->controleerUitgifte(CarbonImmutable::parse('2027-01-01'), CarbonImmutable::parse('2067-01-01'));
            $this->fail('geen fout');
        } catch (ValidationException $e) {
            $this->assertSame('Uitgiftetermijn moet tussen 25 en 30 jaar liggen', $e->getMessage());
        }
        $this->assertSame(50, $m->kindPercentage);
    }

    public function test_locatie_en_geld(): void
    {
        $this->assertSame('Noordzijde, rij 12, graf 7', Locatie::tekst($this->plek()));
        $this->assertSame('Noordzijde, rij 17K, graf 2 (kindergraf)', Locatie::tekst($this->plek(['rij' => '17K', 'nummer' => 2, 'soort' => 'kindergraf'])));
        $this->assertSame('Zuidzijde, rij 30, graf 1', Locatie::tekst($this->plek(['zijde' => 'Z', 'rij' => '30', 'nummer' => 1])));
        $this->assertSame('Urnwand achterkant, vak 9', Locatie::tekst($this->plek(['zijde' => 'U', 'rij' => 'achterkant', 'nummer' => 9, 'soort' => 'urnvak'])));
        $this->assertSame('€ 1.234,50', Geld::euro(123450));
        $this->assertSame('€ 9,00', Geld::euro(900));
        $this->assertSame('-€ 5,00', Geld::euro(-500));
    }
}
