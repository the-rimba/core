<?php

namespace Rimba\Operation\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Rimba\Operation\Enums\WorkCategory;

class Process extends Model
{
    protected $guarded = [];

    protected $casts = [
        'work_category' => WorkCategory::class,
        'is_active' => 'boolean',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function steps(): HasMany
    {
        return $this->hasMany(ProcessStep::class)->orderBy('sequence');
    }

    public function bomItems(): HasMany
    {
        return $this->hasMany(BomItem::class);
    }
}
