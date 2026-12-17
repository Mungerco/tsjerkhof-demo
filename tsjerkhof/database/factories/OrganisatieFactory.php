<?php

namespace Database\Factories;

use App\Domein\Standaardinstellingen;
use App\Models\Organisatie;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Organisatie> */
class OrganisatieFactory extends Factory
{
    public function definition(): array
    {
        $slug = fake()->unique()->slug(2);

        return ['slug' => substr($slug, 0, 40), 'naam' => 'Kerk '.ucfirst($slug), 'instellingen' => Standaardinstellingen::easterein()];
    }
}
