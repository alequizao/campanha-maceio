<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class City extends Model
{
    protected $fillable = ['state_id','tse_code','ibge_code','name','is_capital'];
    protected $casts    = ['is_capital' => 'bool'];

    public function state(): BelongsTo { return $this->belongsTo(State::class); }
    public function zones(): HasMany   { return $this->hasMany(Zone::class); }
}
