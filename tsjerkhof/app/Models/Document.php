<?php

namespace App\Models;

use App\Models\Concerns\HoortBijOrganisatie;
use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    use HoortBijOrganisatie;

    protected $table = 'documenten';

    protected $guarded = ['id'];
}
