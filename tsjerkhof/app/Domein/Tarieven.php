<?php

namespace App\Domein;

/** Tarieven per periode: per soort een lijst [vanaf jaar, bedrag in centen]; een bedrag geldt tot de volgende regel. */
final class Tarieven
{
    /** @param array<string, list<array{0:int,1:int}>> $perSoort */
    private function __construct(public readonly array $perSoort) {}

    /** @param array<string, list<array{0:int,1:int}>> $tarieven */
    public static function fromArray(array $tarieven): self
    {
        foreach ($tarieven as &$regels) {
            usort($regels, fn ($a, $b) => $a[0] <=> $b[0]);
        }

        return new self($tarieven);
    }

    public function op(string $soort, int $jaar): int
    {
        $bedrag = 0;
        foreach ($this->perSoort[$soort] ?? [] as [$vanaf, $centen]) {
            if ($vanaf <= $jaar) {
                $bedrag = (int) $centen;
            }
        }

        return $bedrag;
    }

    public const NAMEN = [
        'uitgifte' => 'Uitgifte van een graf',
        'onderhoudGraf' => 'Jaarlijks onderhoud graf',
        'onderhoudZerk' => 'Jaarlijks onderhoud zerk',
        'delven' => 'Het delven van een graf',
        'plaatsingsrecht' => 'Plaatsingsrecht grafsteen',
        'urnPerJaar' => 'Urnvak in de urnwand, per jaar',
    ];
}
