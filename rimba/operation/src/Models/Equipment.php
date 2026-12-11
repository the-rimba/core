<?php

namespace Rimba\Operation\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Rimba\Operation\Enums\EquipmentType;

class Equipment extends Model
{
    protected $table = 'equipment';

    protected $guarded = [];

    protected $casts = [
        'type' => EquipmentType::class,
        'is_dispatchable' => 'boolean',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'parent_id');
    }

    public function hierarchyScope(): BelongsTo
    {
        return $this->belongsTo(HierarchyScope::class);
    }

    public function children(): HasMany
    {
        return $this->hasMany(Equipment::class, 'parent_id');
    }

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class);
    }

    public function instructionScopes(): MorphMany
    {
        return $this->morphMany(WorkInstructionScope::class, 'scopable');
    }
}
