<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Candidate extends Model
{
    protected $fillable = [
        'election_id','election_round_id','office_id','party_id','coalition_id',
        'state_id','city_id','tse_code','number','legal_name','ballot_name',
        'photo_url','gender','birth_date','cpf','voter_id','occupation',
        'education','status','is_elected'
    ];

    protected $casts = [
        'birth_date'  => 'date',
        'is_elected'  => 'bool',
    ];

    public function election(): BelongsTo  { return $this->belongsTo(Election::class); }
    public function round(): BelongsTo     { return $this->belongsTo(ElectionRound::class, 'election_round_id'); }
    public function office(): BelongsTo    { return $this->belongsTo(Office::class); }
    public function party(): BelongsTo     { return $this->belongsTo(Party::class); }
    public function coalition(): BelongsTo { return $this->belongsTo(Coalition::class); }
    public function state(): BelongsTo     { return $this->belongsTo(State::class); }
    public function city(): BelongsTo      { return $this->belongsTo(City::class); }

    public function totals(): HasMany      { return $this->hasMany(VoteTotal::class); }
    public function sectionVotes(): HasMany { return $this->hasMany(SectionVote::class); }

    public function scopeElected($q)       { return $q->where('is_elected', true); }
    public function scopeForOffice($q, $officeCode)
    {
        return $q->whereHas('office', fn($x) => $x->where('tse_code',$officeCode));
    }
}
