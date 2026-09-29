<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Coalition extends Model
{
    protected $fillable = ['election_id','office_id','state_id','city_id','tse_code','name','composition'];

    public function election(): BelongsTo  { return $this->belongsTo(Election::class); }
    public function office(): BelongsTo    { return $this->belongsTo(Office::class); }
    public function state(): BelongsTo     { return $this->belongsTo(State::class); }
    public function city(): BelongsTo      { return $this->belongsTo(City::class); }
    public function candidates(): HasMany  { return $this->hasMany(Candidate::class); }
}
