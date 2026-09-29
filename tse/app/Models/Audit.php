<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Audit extends Model
{
    protected $fillable = ['election_id','object_type','object_id','action','payload','hash','ip'];
    protected $casts    = ['payload' => 'array'];
}
