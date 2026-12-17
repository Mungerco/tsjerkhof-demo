<?php

namespace App\Models;

use App\Models\Concerns\HoortBijOrganisatie;
use Illuminate\Database\Eloquent\Model;

class Afkoop extends Model
{
    use HoortBijOrganisatie;

    protected $table = 'afkopen';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['ingangsjaar' => 'integer', 'looptijd' => 'integer', 'bedrag' => 'integer', 'ontvangen_op' => 'immutable_date'];
    }
}
