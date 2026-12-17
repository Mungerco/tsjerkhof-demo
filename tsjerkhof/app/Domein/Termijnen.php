<?php

namespace App\Domein;

use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

/** Termijnen uit het reglement van de organisatie (Easterein: uitgifte 25–30 jaar, verlenging 10–30 jaar). */
final class Termijnen
{
    public function __construct(
        public readonly int $uitgifteMin,
        public readonly int $uitgifteMax,
        public readonly int $verlengMin,
        public readonly int $verlengMax,
        public readonly int $kindPercentage,
    ) {}

    /** @param array<string, int> $a */
    public static function fromArray(array $a): self
    {
        return new self(
            (int) ($a['uitgifteMin'] ?? 25), (int) ($a['uitgifteMax'] ?? 30),
            (int) ($a['verlengMin'] ?? 10), (int) ($a['verlengMax'] ?? 30),
            (int) ($a['kindPercentage'] ?? 50),
        );
    }

    public function controleerUitgifte(CarbonImmutable $begin, CarbonImmutable $eind, string $veld = 'eind'): void
    {
        $min = $begin->addYears($this->uitgifteMin);
        $max = $begin->addYears($this->uitgifteMax);
        if ($eind->lt($min) || $eind->gt($max)) {
            throw ValidationException::withMessages([$veld => "Uitgiftetermijn moet tussen {$this->uitgifteMin} en {$this->uitgifteMax} jaar liggen"]);
        }
    }

    public function controleerVerlenging(int $jaren, string $veld = 'jaren'): void
    {
        if ($jaren < $this->verlengMin || $jaren > $this->verlengMax) {
            throw ValidationException::withMessages([$veld => "Verlenging moet tussen {$this->verlengMin} en {$this->verlengMax} jaar liggen"]);
        }
    }

    /** Bedrag voor een kindergraf: percentage van het volle tarief, afgerond op hele centen. */
    public function kind(int $centen): int
    {
        return intdiv($centen * $this->kindPercentage + 50, 100);
    }
}
