<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotaRegel extends Model
{
    protected $table = 'nota_regels';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['bedrag' => 'integer'];
    }
}
