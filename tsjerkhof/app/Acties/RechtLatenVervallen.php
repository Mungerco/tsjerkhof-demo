<?php

namespace App\Acties;

use App\Models\Grafrecht;
use App\Models\Plek;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Laat een verlopen grafrecht vervallen; de plek blijft "vervallen" (niet uitgeven) tot de beheerder haar vrijgeeft. */
class RechtLatenVervallen
{
    public function __invoke(Grafrecht $recht): void
    {
        Gate::authorize('update', $recht);
        if (! $recht->eind->lt(CarbonImmutable::today())) {
            throw ValidationException::withMessages(['recht' => 'Het grafrecht is nog niet verlopen']);
        }
        DB::transaction(function () use ($recht) {
            $recht->update(['lopend' => false, 'vervallen' => true]);
            /** @var Plek $plek */
            $plek = $recht->plek;
            $plek->update(['vervallen' => true]);
        });
    }
}
