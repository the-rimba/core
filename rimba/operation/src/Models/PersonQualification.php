<?php

namespace Rimba\Operation\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class PersonQualification extends Model
{
    protected $guarded = [];

    protected $casts = [
        'valid_until' => 'date',
        'certified_at' => 'datetime',
    ];

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }

    public function jobRole(): BelongsTo
    {
        return $this->belongsTo(JobRole::class);
    }

    public function hierarchyScope(): BelongsTo
    {
        return $this->belongsTo(HierarchyScope::class);
    }

    public function isActive(): bool
    {
        return $this->valid_until === null || $this->valid_until->greaterThanOrEqualTo(today());
    }

    public function qualifiable(): MorphTo
    {
        return $this->morphTo();
    }
}
