<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class State extends Model
{
    protected $fillable = ['uf','name','region','tse_code'];

    public function cities(): HasMany
    {
        return $this->hasMany(City::class);
    }
}
