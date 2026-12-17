<?php

namespace Database\Factories;

use App\Models\Organisatie;
use App\Models\Plek;
use App\Support\HuidigeOrganisatie;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Plek> */
class PlekFactory extends Factory
{
    public function definition(): array
    {
        $rij = (string) fake()->numberBetween(1, 42);
        $nr = fake()->unique()->numberBetween(1, 9999);

        return [
            'organisatie_id' => app(HuidigeOrganisatie::class)->id() ?? Organisatie::factory(),
            'code' => $rij.'-'.str_pad((string) $nr, 2, '0', STR_PAD_LEFT),
            'zijde' => (int) $rij <= 21 ? 'N' : 'Z',
            'rij' => $rij,
            'nummer' => $nr,
            'kolom' => $nr % 25,
            'soort' => 'graf',
            'zerk' => false,
        ];
    }

    public function kindergraf(): static
    {
        return $this->state(['soort' => 'kindergraf']);
    }

    public function urnvak(): static
    {
        return $this->state(fn () => ['soort' => 'urnvak', 'zijde' => 'U', 'rij' => 'voorkant']);
    }
}
