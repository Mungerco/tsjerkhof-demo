<?php

namespace App\Acties;

use App\Models\Plek;
use Illuminate\Support\Facades\Gate;

/** Geeft een vervallen plek weer vrij voor uitgifte (bijvoorbeeld na het ruimen). */
class PlekVrijgeven
{
    public function __invoke(Plek $plek): void
    {
        Gate::authorize('uitgeven', $plek);
        $plek->update(['vervallen' => false]);
    }
}
