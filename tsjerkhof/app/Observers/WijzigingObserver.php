<?php

namespace App\Observers;

use App\Models\Wijziging;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class WijzigingObserver
{
    private const NIET_LOGGEN = ['created_at', 'updated_at', 'lopend_plek_id'];

    public function created(Model $model): void
    {
        $this->log($model, 'aangemaakt', null, $this->zonder($model->getAttributes()));
    }

    public function updated(Model $model): void
    {
        $nieuw = $this->zonder($model->getChanges());
        if ($nieuw === []) {
            return;
        }
        $oud = [];
        foreach (array_keys($nieuw) as $veld) {
            $oud[$veld] = $model->getOriginal($veld);
            $nieuw[$veld] = $model->getAttribute($veld);
        }
        $this->log($model, 'gewijzigd', $oud, $nieuw);
    }

    public function deleted(Model $model): void
    {
        $this->log($model, 'verwijderd', $this->zonder($model->getOriginal()), null);
    }

    /**
     * @param  array<string, mixed>  $a
     * @return array<string, mixed>
     */
    private function zonder(array $a): array
    {
        return array_diff_key($a, array_flip(self::NIET_LOGGEN));
    }

    /**
     * @param  array<string, mixed>|null  $oud
     * @param  array<string, mixed>|null  $nieuw
     */
    private function log(Model $model, string $actie, ?array $oud, ?array $nieuw): void
    {
        Wijziging::create([
            'organisatie_id' => $model->getAttribute('organisatie_id'),
            'user_id' => auth()->id(),
            'model' => Str::snake(class_basename($model)),
            'model_id' => $model->getKey(),
            'actie' => $actie,
            'oud' => $oud,
            'nieuw' => $nieuw,
        ]);
    }
}
