<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Office extends Model
{
    protected $fillable = ['tse_code','name','scope','display_order'];

    public function candidates(): HasMany { return $this->hasMany(Candidate::class); }
}
