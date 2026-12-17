<?php

namespace App\Acties;

use App\Models\Grafrecht;
use App\Models\Notitie;
use App\Models\Overledene;
use App\Models\Plek;
use App\Models\Rechthebbende;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

/** Slaat de bewerkbare gegevens van een dossier op; alleen meegegeven onderdelen worden gewijzigd. */
class DossierOpslaan
{
    /** @param array<string, mixed> $data */
    public function __invoke(Plek $plek, array $data): void
    {
        Gate::authorize('update', $plek);
        $regels = [
            'zerk' => ['sometimes', 'boolean'],
            'monument_type' => ['sometimes', 'nullable', 'string', 'max:255'],
            'materiaal' => ['sometimes', 'nullable', 'string', 'max:255'],
            'staat' => ['sometimes', 'nullable', 'string', 'max:255'],
            'niet_uitgeven' => ['sometimes', 'boolean'],
            'eind' => ['sometimes', 'date'],
            'overeenkomst' => ['sometimes', 'boolean'],
            'overledenen' => ['sometimes', 'array'],
            'notitie' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'rechthebbende' => ['sometimes', 'array'],
        ];
        foreach (Regels::rechthebbende() as $veld => $r) {
            $regels["rechthebbende.{$veld}"] = $r;
        }
        foreach (Regels::overledene() as $veld => $r) {
            $regels["overledenen.*.{$veld}"] = $r;
        }
        if (! array_key_exists('rechthebbende', $data)) {
            $regels = array_filter($regels, fn ($k) => ! str_starts_with($k, 'rechthebbende.'), ARRAY_FILTER_USE_KEY);
        }
        $data = Validator::make($data, $regels)->validate();

        DB::transaction(function () use ($plek, $data) {
            $plek->update(array_intersect_key($data, array_flip(['zerk', 'monument_type', 'materiaal', 'staat', 'niet_uitgeven'])));

            /** @var Grafrecht|null $recht */
            $recht = $plek->lopendRecht()->first();
            if ($recht !== null) {
                $recht->update(array_intersect_key($data, array_flip(['eind', 'overeenkomst'])));
                if (isset($data['rechthebbende'])) {
                    $persoon = $recht->rechthebbende ?? new Rechthebbende(['organisatie_id' => $plek->organisatie_id]);
                    $persoon->fill($data['rechthebbende'])->save();
                    $recht->update(['rechthebbende_id' => $persoon->id]);
                }
            }
            if (array_key_exists('overledenen', $data)) {
                $plek->overledenen()->delete();
                foreach ($data['overledenen'] as $o) {
                    Overledene::create($o + ['organisatie_id' => $plek->organisatie_id, 'plek_id' => $plek->id]);
                }
            }
            if (! empty($data['notitie'])) {
                Notitie::create(['organisatie_id' => $plek->organisatie_id, 'plek_id' => $plek->id, 'user_id' => auth()->id(), 'tekst' => $data['notitie']]);
            }
        });
    }
}
