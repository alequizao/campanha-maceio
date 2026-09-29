<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Party extends Model
{
    protected $fillable = ['number','abbreviation','name','logo_url','color'];

    public function candidates(): HasMany { return $this->hasMany(Candidate::class); }

    public function federations(): BelongsToMany
    {
        return $this->belongsToMany(Federation::class, 'federation_party');
    }
}
