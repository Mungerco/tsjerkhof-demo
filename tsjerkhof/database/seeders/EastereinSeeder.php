<?php

namespace Database\Seeders;

use App\Domein\Standaardinstellingen;
use App\Models\Organisatie;
use App\Models\Plek;
use Illuminate\Database\Seeder;

/** Organisatie Easterein met de officiële indeling (februari 2024) en tarieven (juni 2024). Opnieuw uitvoeren is veilig. */
class EastereinSeeder extends Seeder
{
    public function run(): void
    {
        /** @var array{indeling: array<string, mixed>, plekken: list<array<string, mixed>>} $data */
        $data = json_decode((string) file_get_contents(database_path('data/easterein-indeling.json')), true, flags: JSON_THROW_ON_ERROR);

        $org = Organisatie::firstOrNew(['slug' => 'easterein']);
        $instellingen = $org->exists ? $org->instellingen : Standaardinstellingen::easterein();
        $instellingen['indeling'] = $data['indeling'];
        $org->fill(['naam' => 'Kerk Easterein', 'instellingen' => $instellingen])->save();

        $nu = now();
        $rijen = array_map(fn (array $p) => $p + ['organisatie_id' => $org->id, 'created_at' => $nu, 'updated_at' => $nu], $data['plekken']);
        foreach (array_chunk($rijen, 200) as $deel) {
            Plek::withoutGlobalScopes()->upsert($deel, ['organisatie_id', 'code'], ['zijde', 'rij', 'nummer', 'kolom', 'deel', 'delen', 'soort', 'updated_at']);
        }
    }
}
