<?php

namespace App\Models\Concerns;

use App\Models\Organisatie;
use App\Models\Scopes\OrganisatieScope;
use App\Observers\WijzigingObserver;
use App\Support\HuidigeOrganisatie;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Model hoort bij één organisatie: queries filteren op de huidige organisatie, nieuwe records krijgen haar id, wijzigingen worden gelogd. */
trait HoortBijOrganisatie
{
    public static function bootHoortBijOrganisatie(): void
    {
        static::addGlobalScope(new OrganisatieScope);
        static::creating(function (Model $model) {
            if (empty($model->getAttribute('organisatie_id'))) {
                $model->setAttribute('organisatie_id', app(HuidigeOrganisatie::class)->id());
            }
        });
        $log = new WijzigingObserver;
        static::created(fn (Model $m) => $log->created($m));
        static::updated(fn (Model $m) => $log->updated($m));
        static::deleted(fn (Model $m) => $log->deleted($m));
    }

    /** @return BelongsTo<Organisatie, $this> */
    public function organisatie(): BelongsTo
    {
        return $this->belongsTo(Organisatie::class);
    }
}
