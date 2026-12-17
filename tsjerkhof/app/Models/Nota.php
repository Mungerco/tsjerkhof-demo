<?php

namespace App\Models;

use App\Models\Concerns\HoortBijOrganisatie;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Nota extends Model
{
    use HoortBijOrganisatie;

    protected $table = 'notas';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['jaar' => 'integer', 'datum' => 'immutable_date', 'verzonden_op' => 'immutable_date', 'betaald_op' => 'immutable_date'];
    }

    /** @return BelongsTo<Grafrecht, $this> */
    public function grafrecht(): BelongsTo
    {
        return $this->belongsTo(Grafrecht::class);
    }

    /** @return HasMany<NotaRegel, $this> */
    public function regels(): HasMany
    {
        return $this->hasMany(NotaRegel::class);
    }

    public function totaal(): int
    {
        return (int) $this->regels->sum('bedrag');
    }
}
