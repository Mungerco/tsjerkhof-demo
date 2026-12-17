<?php

namespace App\Policies;

use App\Models\Grafrecht;
use App\Models\User;

class GrafrechtPolicy
{
    public function view(User $user, Grafrecht $recht): bool
    {
        return Rollen::magInzien($user, $recht->organisatie_id);
    }

    public function update(User $user, Grafrecht $recht): bool
    {
        return Rollen::isBeheerder($user, $recht->organisatie_id);
    }
}
