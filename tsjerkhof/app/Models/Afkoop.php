<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Afkoop extends Model
{
    protected $table = 'afkopen';

    protected $guarded = ['id', 'organisatie_id'];

    protected function casts(): array
    {
        return ['ingangsjaar' => 'integer', 'looptijd' => 'integer', 'bedrag' => 'integer', 'ontvangen_op' => 'immutable_date'];
    }
}
