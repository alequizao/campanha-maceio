<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ElectionRound extends Model
{
    protected $fillable = ['election_id','round_number','round_date','tse_code','is_finished'];
    protected $casts = ['round_date'=>'date','is_finished'=>'bool'];

    public function election(): BelongsTo { return $this->belongsTo(Election::class); }
}
