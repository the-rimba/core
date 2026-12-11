<?php

namespace Rimba\Qualification\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QualificationAttemptLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'qualification_attempt_id',
        'person_id',
        'event',
        'ip_address',
        'user_agent',
        'context',
        'logged_at',
    ];

    protected $casts = [
        'context' => 'array',
        'logged_at' => 'datetime',
    ];

    public function getTable(): string
    {
        return config('operations-qualification.table_prefix', 'oq_').'qualification_attempt_logs';
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(QualificationAttempt::class, 'qualification_attempt_id');
    }
}
