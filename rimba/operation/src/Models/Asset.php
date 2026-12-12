<?php

namespace Rimba\Operation\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Rimba\Operation\Enums\AssetStatus;

class Asset extends Model
{
    use SoftDeletes;

    protected $guarded = [];

    protected $casts = [
        'status' => AssetStatus::class,
        'next_calibration_at' => 'date',
        'commissioned_at' => 'date',
    ];

    public function model(): BelongsTo
    {
        return $this->belongsTo(AssetModel::class, 'asset_model_id');
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function isReady(): bool
    {
        $statusValue = $this->status instanceof AssetStatus ? $this->status->value : $this->status;

        return $statusValue === 'operational'
            && (! $this->next_calibration_at || ! $this->next_calibration_at->isPast());
    }
}
