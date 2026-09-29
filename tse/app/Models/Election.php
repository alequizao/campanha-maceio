<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Election extends Model
{
    protected $fillable = ['year','tse_code','name','type','is_active','starts_at','ends_at'];
    protected $casts = [
        'is_active'  => 'bool',
        'starts_at'  => 'datetime',
        'ends_at'    => 'datetime',
    ];

    public function rounds(): HasMany
    {
        return $this->hasMany(ElectionRound::class);
    }

    public function candidates(): HasMany
    {
        return $this->hasMany(Candidate::class);
    }

    public function voteTotals(): HasMany
    {
        return $this->hasMany(VoteTotal::class);
    }

    public function scopeActive($q)
    {
        return $q->where('is_active', true);
    }
}
