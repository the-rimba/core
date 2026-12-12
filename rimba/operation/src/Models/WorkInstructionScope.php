<?php

namespace Rimba\Operation\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class WorkInstructionScope extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_mandatory' => 'boolean',
    ];

    public function workInstruction(): BelongsTo
    {
        return $this->belongsTo(WorkInstruction::class);
    }

    public function scopable(): MorphTo
    {
        return $this->morphTo();
    }
}
