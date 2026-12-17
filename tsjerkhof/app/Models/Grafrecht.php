<?php

namespace App\Models;

use App\Models\Concerns\HoortBijOrganisatie;
use Carbon\CarbonImmutable;
use Database\Factories\GrafrechtFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $organisatie_id
 * @property int $plek_id
 * @property ?int $rechthebbende_id
 * @property CarbonImmutable $begin
 * @property CarbonImmutable $eind
 * @property bool $lopend
 * @property ?int $lopend_plek_id
 * @property bool $vervallen
 * @property bool $overeenkomst
 * @property ?int $betaald_tm
 * @property ?string $verlenging_status
 */
class Grafrecht extends Model
{
    /** @use HasFactory<GrafrechtFactory> */
    use HasFactory, HoortBijOrganisatie;

    protected $table = 'grafrechten';

    protected $guarded = ['id', 'lopend_plek_id'];

    protected function casts(): array
    {
        return ['begin' => 'immutable_date', 'eind' => 'immutable_date', 'lopend' => 'boolean', 'vervallen' => 'boolean',
            'overeenkomst' => 'boolean', 'betaald_tm' => 'integer'];
    }

    protected static function booted(): void
    {
        // Eén lopend recht per plek: de unieke kolom lopend_plek_id is alleen gevuld zolang het recht lopend is.
        static::saving(function (Grafrecht $recht) {
            $recht->lopend_plek_id = $recht->lopend ? $recht->plek_id : null;
        });
    }

    /** @return BelongsTo<Plek, $this> */
    public function plek(): BelongsTo
    {
        return $this->belongsTo(Plek::class);
    }

    /** @return BelongsTo<Rechthebbende, $this> */
    public function rechthebbende(): BelongsTo
    {
        return $this->belongsTo(Rechthebbende::class);
    }

    /** @return HasMany<Nota, $this> */
    public function notas(): HasMany
    {
        return $this->hasMany(Nota::class);
    }
}
