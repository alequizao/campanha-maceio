<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Federation extends Model
{
    protected $fillable = ['tse_code','name'];

    public function parties(): BelongsToMany
    {
        return $this->belongsToMany(Party::class, 'federation_party');
    }
}
