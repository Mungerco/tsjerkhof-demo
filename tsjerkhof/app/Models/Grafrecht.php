<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Grafrecht extends Model
{
    protected $table = 'grafrechten';

    protected $guarded = ['id', 'organisatie_id'];

    protected function casts(): array
    {
        return ['begin' => 'immutable_date', 'eind' => 'immutable_date', 'lopend' => 'boolean', 'vervallen' => 'boolean'];
    }
}
