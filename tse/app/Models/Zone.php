<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Zone extends Model
{
    protected $fillable = ['city_id','number'];

    public function city(): BelongsTo   { return $this->belongsTo(City::class); }
    public function sections(): HasMany { return $this->hasMany(Section::class); }
}
