<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Section extends Model
{
    protected $fillable = ['zone_id','polling_place_id','number','eligible_voters'];

    public function zone(): BelongsTo         { return $this->belongsTo(Zone::class); }
    public function pollingPlace(): BelongsTo { return $this->belongsTo(PollingPlace::class); }
    public function ballotBoxes(): HasMany    { return $this->hasMany(BallotBox::class); }
    public function votes(): HasMany          { return $this->hasMany(SectionVote::class); }
}
