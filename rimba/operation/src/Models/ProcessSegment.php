<?php

namespace Rimba\Operation\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class ProcessSegment extends Model
{
    protected $fillable = [
        'hierarchy_scope_id',
        'work_instruction_id',
        'code',
        'name',
        'sequence',
        'standard_duration_seconds',
    ];

    public function hierarchyScope(): BelongsTo
    {
        return $this->belongsTo(HierarchyScope::class);
    }

    public function workInstruction(): BelongsTo
    {
        return $this->belongsTo(WorkInstruction::class);
    }

    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class);
    }

    public function qualifications(): MorphMany
    {
        return $this->morphMany(PersonQualification::class, 'qualifiable');
    }
}
