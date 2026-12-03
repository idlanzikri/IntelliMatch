<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class IndustryDemand extends Model
{
    protected $fillable = ['source', 'source_id', 'sector', 'demand', 'location', 'cluster'];

    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class);
    }
}
