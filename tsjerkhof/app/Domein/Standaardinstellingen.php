<?php

namespace App\Domein;

/** Instellingen van Easterein (tarieven juni 2024, reglement 2021); standaard voor nieuwe organisaties. */
final class Standaardinstellingen
{
    /** @return array{tarieven: array<string, list<array{0:int,1:int}>>, termijnen: array<string,int>, vlakken: list<array<string,mixed>>} */
    public static function easterein(): array
    {
        $onderhoud = [[2023, 1800], [2028, 2250], [2033, 2750], [2038, 3000]];

        return [
            'tarieven' => [
                'uitgifte' => [[2023, 17500], [2028, 19000], [2033, 21000], [2038, 22500], [2043, 25000], [2048, 27500], [2053, 30000]],
                'onderhoudGraf' => $onderhoud,
                'onderhoudZerk' => $onderhoud,
                'delven' => [[2023, 60000], [2028, 65000], [2033, 75000], [2038, 85000]],
                'plaatsingsrecht' => [[2023, 6000], [2028, 6750], [2033, 7500], [2038, 8250]],
                'urnPerJaar' => [[2023, 3200]],
            ],
            'termijnen' => ['uitgifteMin' => 25, 'uitgifteMax' => 30, 'verlengMin' => 10, 'verlengMax' => 30, 'kindPercentage' => 50],
            'vlakken' => [],
        ];
    }
}
