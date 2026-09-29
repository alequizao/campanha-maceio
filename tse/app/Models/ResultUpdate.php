<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResultUpdate extends Model
{
    protected $fillable = ['election_id','office_id','scope','state_id','city_id','percent_processed','summary','snapshot_at'];
    protected $casts    = ['summary' => 'array','snapshot_at' => 'datetime'];
}
