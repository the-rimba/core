<?php

namespace Rimba\Operation\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class AssetModel extends Model
{
    protected $guarded = [];

    protected $casts = [
        'specs' => 'array',
    ];

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class);
    }

    public function instructionScopes(): MorphMany
    {
        return $this->morphMany(WorkInstructionScope::class, 'scopable');
    }
}
