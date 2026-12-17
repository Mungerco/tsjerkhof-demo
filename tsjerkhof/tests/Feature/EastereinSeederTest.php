<?php

namespace Tests\Feature;

use App\Models\Grafrecht;
use App\Models\Organisatie;
use App\Models\Plek;
use Database\Seeders\DemoDossiersSeeder;
use Database\Seeders\EastereinSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EastereinSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_indeling_van_easterein(): void
    {
        $this->seed(EastereinSeeder::class);

        $org = Organisatie::where('slug', 'easterein')->sole();
        $this->assertSame(17500, $org->tarieven()->op('uitgifte', 2027));
        $this->assertCount(6, $org->instellingen['indeling']['vlakken']);
        $this->assertSame(830, Plek::count());
        $this->assertSame(814, Plek::where('soort', '!=', 'urnvak')->count());
        $this->assertSame(16, Plek::where('soort', 'urnvak')->count());
        $this->assertSame(23, Plek::where('rij', '24')->count());
        $k = Plek::where('code', '17K-02')->sole();
        $this->assertSame(['kindergraf', 2, 2], [$k->soort, $k->deel, $k->delen]);

        $this->seed(EastereinSeeder::class);
        $this->assertSame(830, Plek::count());
    }

    public function test_demodossiers_zijn_herhaalbaar(): void
    {
        $this->seed(EastereinSeeder::class);
        $this->seed(DemoDossiersSeeder::class);
        $aantal = Grafrecht::count();
        $this->assertGreaterThan(500, $aantal);
        $this->assertLessThan(700, $aantal);
        $this->seed(DemoDossiersSeeder::class);
        $this->assertSame($aantal, Grafrecht::count());
    }
}
