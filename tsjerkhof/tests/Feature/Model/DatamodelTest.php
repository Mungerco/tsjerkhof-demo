<?php

namespace Tests\Feature\Model;

use App\Models\Grafrecht;
use App\Models\Organisatie;
use App\Models\Plek;
use App\Models\User;
use App\Models\Wijziging;
use App\Support\HuidigeOrganisatie;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatamodelTest extends TestCase
{
    use RefreshDatabase;

    public function test_scope_toont_alleen_plekken_van_de_huidige_organisatie(): void
    {
        $easterein = Organisatie::factory()->create(['slug' => 'easterein']);
        $wommels = Organisatie::factory()->create(['slug' => 'wommels']);
        Plek::factory()->count(3)->for($easterein)->create();
        Plek::factory()->count(2)->for($wommels)->create();

        app(HuidigeOrganisatie::class)->zet($easterein, 'beheerder');
        $this->assertSame(3, Plek::count());

        $nieuw = Plek::factory()->make(['organisatie_id' => null]);
        $nieuw->save();
        $this->assertSame($easterein->id, $nieuw->organisatie_id);
    }

    public function test_wijziging_komt_in_het_log(): void
    {
        $org = Organisatie::factory()->create();
        $user = User::factory()->create();
        $this->actingAs($user);
        app(HuidigeOrganisatie::class)->zet($org, 'beheerder');
        $plek = Plek::factory()->create(['zerk' => false]);

        $plek->update(['zerk' => true]);

        $log = Wijziging::where('actie', 'gewijzigd')->sole();
        $this->assertSame($user->id, $log->user_id);
        $this->assertSame($org->id, $log->organisatie_id);
        $this->assertSame('plek', $log->model);
        $this->assertSame(['zerk' => false], $log->oud);
        $this->assertSame(['zerk' => true], $log->nieuw);
    }

    public function test_maar_een_lopend_recht_per_plek(): void
    {
        $org = Organisatie::factory()->create();
        app(HuidigeOrganisatie::class)->zet($org, 'beheerder');
        $plek = Plek::factory()->create();
        Grafrecht::factory()->for($plek)->create(['lopend' => true]);
        Grafrecht::factory()->for($plek)->create(['lopend' => false]);

        $this->expectException(UniqueConstraintViolationException::class);
        Grafrecht::factory()->for($plek)->create(['lopend' => true]);
    }
}
