<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plek extends Model
{
    protected $table = 'plekken';

    protected $guarded = ['id', 'organisatie_id'];

    protected function casts(): array
    {
        return ['zerk' => 'boolean', 'niet_uitgeven' => 'boolean', 'vervallen' => 'boolean', 'nummer' => 'integer'];
    }

    /** @return HasMany<Afkoop, $this> */
    public function afkopen(): HasMany
    {
        return $this->hasMany(Afkoop::class);
    }
}
