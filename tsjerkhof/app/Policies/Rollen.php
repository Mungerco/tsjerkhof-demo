<?php

namespace App\Policies;

use App\Models\Lidmaatschap;
use App\Models\User;

/** Rol van een gebruiker in een organisatie: beheerder | meelezer | platform (alleen inzien) | null. */
final class Rollen
{
    public static function van(User $user, int $organisatieId): ?string
    {
        $rol = Lidmaatschap::where('user_id', $user->id)->where('organisatie_id', $organisatieId)->value('rol');
        if (is_string($rol)) {
            return $rol;
        }

        return $user->is_platformbeheerder ? 'platform' : null;
    }

    public static function magInzien(User $user, int $organisatieId): bool
    {
        return self::van($user, $organisatieId) !== null;
    }

    public static function isBeheerder(User $user, int $organisatieId): bool
    {
        return self::van($user, $organisatieId) === 'beheerder';
    }
}
