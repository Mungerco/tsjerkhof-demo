<?php

namespace App\Models\Scopes;

use App\Support\HuidigeOrganisatie;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/** @implements Scope<Model> */
class OrganisatieScope implements Scope
{
    /** @param Builder<covariant Model> $builder */
    public function apply(Builder $builder, Model $model): void
    {
        $id = app(HuidigeOrganisatie::class)->id();
        if ($id !== null) {
            $builder->where($model->qualifyColumn('organisatie_id'), $id);
        }
    }
}
