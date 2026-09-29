<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BallotBoxVote extends Model
{
    protected $fillable = ['ballot_box_id','office_id','candidate_id','votes','vote_type'];

    public function ballotBox(): BelongsTo { return $this->belongsTo(BallotBox::class); }
    public function office(): BelongsTo    { return $this->belongsTo(Office::class); }
    public function candidate(): BelongsTo { return $this->belongsTo(Candidate::class); }
}
