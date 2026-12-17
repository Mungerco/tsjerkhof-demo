<?php

namespace Tests\Feature;

use App\Models\Lidmaatschap;
use App\Models\Organisatie;
use App\Models\Plek;
use App\Models\User;
use App\Models\Wijziging;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class ToegangTest extends TestCase
{
    use RefreshDatabase;

    private Organisatie $easterein;

    private Organisatie $wommels;

    protected function setUp(): void
    {
        parent::setUp();
        $this->easterein = Organisatie::factory()->create(['slug' => 'easterein', 'naam' => 'Kerk Easterein']);
        $this->wommels = Organisatie::factory()->create(['slug' => 'wommels', 'naam' => 'Kerk Wommels']);
    }

    private function lid(Organisatie $o, string $rol): User
    {
        $u = User::factory()->create();
        Lidmaatschap::create(['user_id' => $u->id, 'organisatie_id' => $o->id, 'rol' => $rol]);

        return $u;
    }

    public function test_niet_ingelogd_gaat_naar_inloggen(): void
    {
        $this->get('/easterein')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Inloggen');
    }

    public function test_lid_van_andere_kerk_krijgt_geen_toegang(): void
    {
        $this->actingAs($this->lid($this->wommels, 'beheerder'))
            ->get('/easterein')->assertForbidden()->assertSee('Geen toegang tot deze begraafplaats');
    }

    public function test_lid_ziet_eigen_kerk(): void
    {
        $this->actingAs($this->lid($this->easterein, 'meelezer'))->get('/easterein')->assertOk()->assertSee('Kerk Easterein');
    }

    public function test_plek_van_andere_kerk_geeft_404(): void
    {
        $vreemd = Plek::factory()->for($this->wommels)->create(['code' => '01-01']);
        Plek::factory()->for($this->easterein)->create(['code' => '02-02']);
        $u = $this->lid($this->easterein, 'beheerder');

        $this->actingAs($u)->get('/easterein/plekken/01-01')->assertNotFound();
        $this->actingAs($u)->get('/easterein/plekken/02-02')->assertOk();
        $this->assertNotNull($vreemd->id);
    }

    public function test_rollen_in_policies(): void
    {
        $plek = Plek::factory()->for($this->easterein)->create();
        $meelezer = $this->lid($this->easterein, 'meelezer');
        $beheerder = $this->lid($this->easterein, 'beheerder');
        $buiten = $this->lid($this->wommels, 'beheerder');

        $this->assertTrue(Gate::forUser($meelezer)->allows('view', $plek));
        $this->assertFalse(Gate::forUser($meelezer)->allows('uitgeven', $plek));
        $this->assertTrue(Gate::forUser($beheerder)->allows('uitgeven', $plek));
        $this->assertFalse(Gate::forUser($buiten)->allows('view', $plek));
        $this->assertFalse(Gate::forUser($meelezer)->allows('beheren', $this->easterein));
        $this->assertTrue(Gate::forUser($beheerder)->allows('beheren', $this->easterein));
    }

    public function test_platformbeheerder_mag_inzien_en_dat_wordt_gelogd(): void
    {
        $p = User::factory()->create(['is_platformbeheerder' => true]);
        $plek = Plek::factory()->for($this->easterein)->create();

        $this->actingAs($p)->get('/easterein')->assertOk();
        $this->actingAs($p)->get('/easterein')->assertOk();

        $this->assertSame(1, Wijziging::where('actie', 'inzage')->where('organisatie_id', $this->easterein->id)->count());
        $this->assertTrue(Gate::forUser($p)->allows('view', $plek));
        $this->assertFalse(Gate::forUser($p)->allows('uitgeven', $plek));
    }

    public function test_startpagina_stuurt_door_naar_enige_kerk(): void
    {
        $this->actingAs($this->lid($this->easterein, 'meelezer'))->get('/')->assertRedirect('/easterein');

        $twee = $this->lid($this->easterein, 'meelezer');
        Lidmaatschap::create(['user_id' => $twee->id, 'organisatie_id' => $this->wommels->id, 'rol' => 'meelezer']);
        $this->actingAs($twee)->get('/')->assertOk()->assertSee('Kerk Wommels')->assertSee('Kerk Easterein');
    }
}
