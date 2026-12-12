<?php

namespace Rimba\Operation\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkOrder extends Model
{
    protected $fillable = [
        'hierarchy_scope_id',
        'equipment_id',
        'process_segment_id',
        'order_number',
        'status',
        'product_id',
        'process_id',
        'target_quantity',
        'completed_quantity',
        'scheduled_start',
        'scheduled_end',
    ];

    protected $casts = [
        'scheduled_start' => 'datetime',
        'scheduled_end' => 'datetime',
    ];

    public function hierarchyScope(): BelongsTo
    {
        return $this->belongsTo(HierarchyScope::class);
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function processSegment(): BelongsTo
    {
        return $this->belongsTo(ProcessSegment::class);
    }
}
