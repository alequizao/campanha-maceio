<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BallotBox extends Model
{
    protected $fillable = ['section_id','serial','hash','transmitted_at'];
    protected $casts    = ['transmitted_at'=>'datetime'];

    public function section(): BelongsTo { return $this->belongsTo(Section::class); }
    public function votes(): HasMany     { return $this->hasMany(BallotBoxVote::class); }
}
