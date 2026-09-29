<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VoteTotal extends Model
{
    protected $fillable = [
        'election_id','election_round_id','office_id','scope','state_id','city_id','candidate_id',
        'nominal_votes','legend_votes','valid_votes','null_votes','blank_votes','total_votes',
        'eligible_voters','attended','abstentions','percent_processed','percent_attended',
        'sections_total','sections_processed','snapshot_at'
    ];

    protected $casts = [
        'snapshot_at'        => 'datetime',
        'percent_processed'  => 'float',
        'percent_attended'   => 'float',
    ];

    public function election(): BelongsTo  { return $this->belongsTo(Election::class); }
    public function round(): BelongsTo     { return $this->belongsTo(ElectionRound::class, 'election_round_id'); }
    public function office(): BelongsTo    { return $this->belongsTo(Office::class); }
    public function state(): BelongsTo     { return $this->belongsTo(State::class); }
    public function city(): BelongsTo      { return $this->belongsTo(City::class); }
    public function candidate(): BelongsTo { return $this->belongsTo(Candidate::class); }
}
