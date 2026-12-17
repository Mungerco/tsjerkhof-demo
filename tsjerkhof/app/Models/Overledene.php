<?php

namespace App\Models;

use App\Models\Concerns\HoortBijOrganisatie;
use Illuminate\Database\Eloquent\Model;

class Overledene extends Model
{
    use HoortBijOrganisatie;

    protected $table = 'overledenen';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['geboren' => 'immutable_date', 'overleden' => 'immutable_date', 'bijgezet' => 'immutable_date'];
    }
}
