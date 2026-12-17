<?php

namespace Database\Factories;

use App\Models\Rechthebbende;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Rechthebbende> */
class RechthebbendeFactory extends Factory
{
    public function definition(): array
    {
        return ['naam' => fake()->name(), 'adres' => fake()->streetAddress(), 'postcode' => '8735 AA', 'plaats' => 'Easterein'];
    }
}
