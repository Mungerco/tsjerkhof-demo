<?php

namespace Tests\Feature\Acties;

use App\Acties\BetalingRegistreren;
use App\Acties\DossierOpslaan;
use App\Acties\GrafrechtVerlengen;
use App\Acties\GrafUitgeven;
use App\Acties\PlekVrijgeven;
use App\Acties\RechtLatenVervallen;
use App\Domein\GrafStatus;
use App\Models\Grafrecht;
use App\Models\Lidmaatschap;
use App\Models\Nota;
use App\Models\Organisatie;
use App\Models\Plek;
use App\Models\User;
use App\Support\HuidigeOrganisatie;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ActiesTest extends TestCase
{
    use RefreshDatabase;

    private Organisatie $org;

    protected function setUp(): void
    {
        parent::setUp();
        CarbonImmutable::setTestNow('2026-12-17');
        $this->org = Organisatie::factory()->create(['slug' => 'easterein']);
        app(HuidigeOrganisatie::class)->zet($this->org, 'beheerder');
        $this->alsRol('beheerder');
    }

    private function alsRol(string $rol): User
    {
        $u = User::factory()->create();
        Lidmaatschap::create(['user_id' => $u->id, 'organisatie_id' => $this->org->id, 'rol' => $rol]);
        $this->actingAs($u);

        return $u;
    }

    private function uitgeven(Plek $plek, string $begin = '2027-01-01', string $eind = '2057-01-01'): Grafrecht
    {
        return app(GrafUitgeven::class)($plek, CarbonImmutable::parse($begin), CarbonImmutable::parse($eind),
            ['naam' => 'Jânke Hoekstra', 'adres' => 'Haadwei 1', 'postcode' => '8735 AA', 'plaats' => 'Easterein'], null);
    }

    private function fout(callable $f): string
    {
        try {
            $f();
        } catch (ValidationException $e) {
            return $e->getMessage();
        }
        $this->fail('Geen validatiefout');
    }

    public function test_uitgeven_maakt_recht_en_eenmalige_nota(): void
    {
        $plek = Plek::factory()->create();
        $recht = $this->uitgeven($plek);

        $this->assertTrue($recht->lopend);
        $this->assertSame('Jânke Hoekstra', $recht->rechthebbende->naam);
        $this->assertSame(GrafStatus::Actief, $plek->fresh()->status());
        $nota = Nota::where('grafrecht_id', $recht->id)->sole();
        $this->assertSame(['eenmalig', 'concept', 2027, 17500], [$nota->soort, $nota->status, $nota->jaar, $nota->totaal()]);
    }

    public function test_kindergraf_betaalt_de_helft(): void
    {
        $recht = $this->uitgeven(Plek::factory()->kindergraf()->create(), '2028-03-01', '2058-03-01');
        $this->assertSame(9500, Nota::where('grafrecht_id', $recht->id)->sole()->totaal());
    }

    public function test_termijn_buiten_reglement(): void
    {
        $plek = Plek::factory()->create();
        $this->assertSame('Uitgiftetermijn moet tussen 25 en 30 jaar liggen', $this->fout(fn () => $this->uitgeven($plek, '2027-01-01', '2067-01-01')));
        $this->assertSame(0, Grafrecht::count());
    }

    public function test_plek_die_al_uitgegeven_is(): void
    {
        $plek = Plek::factory()->create();
        $this->uitgeven($plek);
        $this->assertSame('Deze plek is net uitgegeven', $this->fout(fn () => $this->uitgeven($plek)));
        $this->assertSame(1, Grafrecht::count());

        $dicht = Plek::factory()->create(['niet_uitgeven' => true]);
        $this->assertSame('Deze plek wordt niet uitgegeven', $this->fout(fn () => $this->uitgeven($dicht)));
    }

    public function test_meelezer_mag_niets_wijzigen(): void
    {
        $plek = Plek::factory()->create();
        $this->alsRol('meelezer');
        $this->expectException(AuthorizationException::class);
        try {
            $this->uitgeven($plek);
        } finally {
            $this->assertSame(0, Grafrecht::count());
        }
    }

    public function test_verlengen(): void
    {
        $recht = Grafrecht::factory()->create(['eind' => '2040-01-01']);
        $this->assertSame('Verlenging moet tussen 10 en 30 jaar liggen', $this->fout(fn () => app(GrafrechtVerlengen::class)($recht, 5)));

        $nieuw = app(GrafrechtVerlengen::class)($recht, 20);
        $this->assertSame('2060-01-01', $nieuw->eind->toDateString());
        $this->assertStringContainsString('Grafrecht verlengd met 20 jaar', $recht->plek->notities()->first()->tekst);
    }

    public function test_betaling_registreren(): void
    {
        $recht = Grafrecht::factory()->create();
        $nota = app(BetalingRegistreren::class)($recht, 2026);
        $this->assertSame(['jaarlijks', 'betaald', 1800], [$nota->soort, $nota->status, $nota->totaal()]);
        $this->assertSame(2026, $recht->fresh()->betaald_tm);
        $this->assertSame('Dit jaar is al betaald', $this->fout(fn () => app(BetalingRegistreren::class)($recht, 2026)));
    }

    public function test_vervallen_en_vrijgeven(): void
    {
        $toekomst = Grafrecht::factory()->create(['eind' => '2030-01-01']);
        $this->assertSame('Het grafrecht is nog niet verlopen', $this->fout(fn () => app(RechtLatenVervallen::class)($toekomst)));

        $oud = Grafrecht::factory()->create(['eind' => '2020-01-01']);
        app(RechtLatenVervallen::class)($oud);
        $plek = $oud->plek->fresh();
        $this->assertSame(GrafStatus::Vervallen, $plek->status());
        $this->assertSame('Deze plek wordt niet uitgegeven', $this->fout(fn () => $this->uitgeven($plek)));

        app(PlekVrijgeven::class)($plek);
        $this->assertSame(GrafStatus::Vrij, $plek->fresh()->status());
        $this->uitgeven($plek->fresh());
        $this->assertSame(2, $plek->grafrechten()->count());
    }

    public function test_dossier_opslaan(): void
    {
        $recht = Grafrecht::factory()->create();
        app(DossierOpslaan::class)($recht->plek, [
            'rechthebbende' => ['naam' => 'Sjoerd de Vries', 'adres' => 'Tsjerkepaad 2', 'postcode' => '8735 AB', 'plaats' => 'Easterein'],
            'zerk' => true,
            'overeenkomst' => false,
            'eind' => '2045-06-01',
            'overledenen' => [['naam' => 'Sytske de Vries', 'overleden' => '2001-04-03']],
            'notitie' => 'Zerk staat scheef',
        ]);
        $plek = $recht->plek->fresh();
        $this->assertTrue($plek->zerk);
        $this->assertSame('Sjoerd de Vries', $plek->lopendRecht->rechthebbende->naam);
        $this->assertSame('2045-06-01', $plek->lopendRecht->eind->toDateString());
        $this->assertSame(['Sytske de Vries'], $plek->overledenen->pluck('naam')->all());
        $this->assertSame('Zerk staat scheef', $plek->notities()->first()->tekst);

        $this->assertNotSame('', $this->fout(fn () => app(DossierOpslaan::class)($plek, ['rechthebbende' => ['naam' => '']])));
    }
}
