<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SectionVote extends Model
{
    protected $fillable = ['section_id','election_round_id','office_id','candidate_id','votes','vote_type'];
    protected $casts    = ['votes' => 'int'];

    public function section(): BelongsTo   { return $this->belongsTo(Section::class); }
    public function office(): BelongsTo    { return $this->belongsTo(Office::class); }
    public function candidate(): BelongsTo { return $this->belongsTo(Candidate::class); }
}
