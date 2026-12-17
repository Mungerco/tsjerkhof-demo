<?php

namespace App\Models;

use App\Models\Concerns\HoortBijOrganisatie;
use Database\Factories\RechthebbendeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Rechthebbende extends Model
{
    /** @use HasFactory<RechthebbendeFactory> */
    use HasFactory, HoortBijOrganisatie;

    protected $table = 'rechthebbenden';

    protected $guarded = ['id'];
}
