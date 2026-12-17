<?php

namespace Database\Seeders;

use App\Models\Lidmaatschap;
use App\Models\Organisatie;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Lokale ontwikkelomgeving: Easterein met fictieve dossiers en drie testgebruikers (wachtwoord "password"). */
    public function run(): void
    {
        $this->call([EastereinSeeder::class, DemoDossiersSeeder::class]);
        $org = Organisatie::where('slug', 'easterein')->firstOrFail();

        foreach ([['beheerder@voorbeeld.nl', 'Beheerder Easterein', 'beheerder'], ['meelezer@voorbeeld.nl', 'Meelezer Easterein', 'meelezer']] as [$email, $naam, $rol]) {
            $user = User::updateOrCreate(['email' => $email], ['name' => $naam, 'password' => 'password']);
            Lidmaatschap::updateOrCreate(['user_id' => $user->id, 'organisatie_id' => $org->id], ['rol' => $rol]);
        }
        User::updateOrCreate(['email' => 'platform@voorbeeld.nl'], ['name' => 'Platformbeheerder', 'password' => 'password', 'is_platformbeheerder' => true]);
    }
}
