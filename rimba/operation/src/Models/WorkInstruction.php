<?php

namespace Rimba\Operation\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkInstruction extends Model
{
    protected $guarded = [];

    public function scopes(): HasMany
    {
        return $this->hasMany(WorkInstructionScope::class);
    }

    public function processSegments(): HasMany
    {
        return $this->hasMany(ProcessSegment::class);
    }
}
