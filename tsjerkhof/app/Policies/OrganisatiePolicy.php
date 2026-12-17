<?php

namespace App\Policies;

use App\Models\Organisatie;
use App\Models\User;

class OrganisatiePolicy
{
    public function view(User $user, Organisatie $organisatie): bool
    {
        return Rollen::magInzien($user, $organisatie->id);
    }

    /** Instellingen, tarieven en gebruikers beheren. */
    public function beheren(User $user, Organisatie $organisatie): bool
    {
        return Rollen::isBeheerder($user, $organisatie->id);
    }
}
