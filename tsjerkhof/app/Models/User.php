<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property bool $is_platformbeheerder
 */
#[Fillable(['name', 'email', 'password', 'is_platformbeheerder'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_platformbeheerder' => 'boolean',
        ];
    }

    /** @return BelongsToMany<Organisatie, $this> */
    public function organisaties(): BelongsToMany
    {
        return $this->belongsToMany(Organisatie::class, 'lidmaatschappen')->withPivot('rol')->withTimestamps();
    }

    /** beheerder | meelezer, of null als de gebruiker geen lid is. */
    public function rolIn(Organisatie $organisatie): ?string
    {
        $rol = Lidmaatschap::where('user_id', $this->id)->where('organisatie_id', $organisatie->id)->value('rol');

        return is_string($rol) ? $rol : null;
    }
}
