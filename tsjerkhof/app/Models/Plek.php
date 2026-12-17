<?php

namespace App\Models;

use App\Domein\GrafStatus;
use App\Domein\Statusbepaling;
use App\Models\Concerns\HoortBijOrganisatie;
use Carbon\CarbonImmutable;
use Database\Factories\PlekFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $organisatie_id
 * @property string $code
 * @property string $zijde
 * @property string $rij
 * @property int $nummer
 * @property int $kolom
 * @property int $deel
 * @property int $delen
 * @property string $soort
 * @property bool $niet_uitgeven
 * @property bool $vervallen
 * @property bool $zerk
 * @property ?string $monument_type
 * @property ?string $materiaal
 * @property ?string $staat
 */
class Plek extends Model
{
    /** @use HasFactory<PlekFactory> */
    use HasFactory, HoortBijOrganisatie;

    protected $table = 'plekken';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['zerk' => 'boolean', 'niet_uitgeven' => 'boolean', 'vervallen' => 'boolean', 'nummer' => 'integer',
            'kolom' => 'integer', 'deel' => 'integer', 'delen' => 'integer'];
    }

    /** @return HasMany<Afkoop, $this> */
    public function afkopen(): HasMany
    {
        return $this->hasMany(Afkoop::class);
    }

    /** @return HasMany<Grafrecht, $this> */
    public function grafrechten(): HasMany
    {
        return $this->hasMany(Grafrecht::class);
    }

    /** @return HasOne<Grafrecht, $this> */
    public function lopendRecht(): HasOne
    {
        return $this->hasOne(Grafrecht::class)->where('lopend', true);
    }

    /** @return HasMany<Overledene, $this> */
    public function overledenen(): HasMany
    {
        return $this->hasMany(Overledene::class);
    }

    /** @return HasMany<Notitie, $this> */
    public function notities(): HasMany
    {
        return $this->hasMany(Notitie::class)->latest();
    }

    public function status(?CarbonImmutable $vandaag = null): GrafStatus
    {
        return Statusbepaling::voor($this->lopendRecht, $vandaag ?? CarbonImmutable::today(), $this->vervallen);
    }
}
