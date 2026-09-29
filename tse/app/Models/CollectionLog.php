<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CollectionLog extends Model
{
    protected $fillable = ['endpoint','scope','status_code','payload_bytes','duration_ms','success','error','processed_at'];
    protected $casts    = ['success' => 'bool','processed_at' => 'datetime'];
}
