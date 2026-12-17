<?php

namespace App\Models;

use App\Domein\Tarieven;
use App\Domein\Termijnen;
use Database\Factories\OrganisatieFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $slug
 * @property string $naam
 * @property array<string, mixed> $instellingen
 */
class Organisatie extends Model
{
    /** @use HasFactory<OrganisatieFactory> */
    use HasFactory;

    protected $table = 'organisaties';

    protected $fillable = ['slug', 'naam', 'instellingen'];

    protected function casts(): array
    {
        return ['instellingen' => 'array'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function tarieven(): Tarieven
    {
        return Tarieven::fromArray($this->instellingen['tarieven'] ?? []);
    }

    public function termijnen(): Termijnen
    {
        return Termijnen::fromArray($this->instellingen['termijnen'] ?? []);
    }

    /** @return BelongsToMany<User, $this> */
    public function gebruikers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'lidmaatschappen')->withPivot('rol')->withTimestamps();
    }

    /** @return HasMany<Plek, $this> */
    public function plekken(): HasMany
    {
        return $this->hasMany(Plek::class);
    }

    /** @return HasMany<Lidmaatschap, $this> */
    public function lidmaatschappen(): HasMany
    {
        return $this->hasMany(Lidmaatschap::class);
    }
}
