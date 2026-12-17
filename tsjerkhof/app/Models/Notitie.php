<?php

namespace App\Models;

use App\Models\Concerns\HoortBijOrganisatie;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notitie extends Model
{
    use HoortBijOrganisatie;

    protected $table = 'notities';

    protected $guarded = ['id'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
