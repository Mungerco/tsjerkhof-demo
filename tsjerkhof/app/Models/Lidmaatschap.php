<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Lidmaatschap extends Model
{
    protected $table = 'lidmaatschappen';

    protected $fillable = ['user_id', 'organisatie_id', 'rol'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Organisatie, $this> */
    public function organisatie(): BelongsTo
    {
        return $this->belongsTo(Organisatie::class);
    }
}
