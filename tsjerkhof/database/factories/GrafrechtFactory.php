<?php

namespace Database\Factories;

use App\Models\Grafrecht;
use App\Models\Plek;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Grafrecht> */
class GrafrechtFactory extends Factory
{
    public function definition(): array
    {
        return [
            'plek_id' => Plek::factory(),
            'organisatie_id' => fn (array $a) => Plek::withoutGlobalScopes()->find($a['plek_id'])?->organisatie_id,
            'begin' => '2010-01-01',
            'eind' => '2040-01-01',
            'lopend' => true,
            'overeenkomst' => true,
        ];
    }
}
