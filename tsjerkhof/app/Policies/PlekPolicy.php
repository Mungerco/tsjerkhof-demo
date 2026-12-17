<?php

namespace App\Policies;

use App\Models\Plek;
use App\Models\User;

class PlekPolicy
{
    public function view(User $user, Plek $plek): bool
    {
        return Rollen::magInzien($user, $plek->organisatie_id);
    }

    public function update(User $user, Plek $plek): bool
    {
        return Rollen::isBeheerder($user, $plek->organisatie_id);
    }

    public function uitgeven(User $user, Plek $plek): bool
    {
        return Rollen::isBeheerder($user, $plek->organisatie_id);
    }
}
