<?php

namespace Rimba\Qualification\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class QualificationAttempt extends Model
{
    use LogsActivity;

    protected $fillable = [
        'attempt_code',
        'qualification_test_id',
        'person_id',
        'status',
        'presented_questions',
        'submitted_answers',
        'score',
        'is_passed',
        'started_at',
        'submitted_at',
    ];

    protected $casts = [
        'presented_questions' => 'array',
        'submitted_answers' => 'array',
        'score' => 'decimal:2',
        'is_passed' => 'boolean',
        'started_at' => 'datetime',
        'submitted_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $attempt) {
            if (empty($attempt->attempt_code)) {
                $attempt->attempt_code = 'ATT-'.strtoupper(Str::random(8));
            }
            if (empty($attempt->started_at)) {
                $attempt->started_at = now();
            }
        });
    }

    public function getTable(): string
    {
        return config('operations-qualification.table_prefix', 'oq_').'qualification_attempts';
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName(config('operations-qualification.activity_log_name', 'operations_qualification'))
            ->logOnly(['attempt_code', 'status', 'score', 'is_passed', 'submitted_at'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function test(): BelongsTo
    {
        return $this->belongsTo(QualificationTest::class, 'qualification_test_id');
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(config('operations-qualification.person_model'), 'person_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(QualificationAttemptLog::class, 'qualification_attempt_id');
    }

    public function result(): HasOne
    {
        return $this->hasOne(QualificationTestResult::class, 'qualification_attempt_id');
    }

    public function logLifecycleEvent(string $event, array $context = []): QualificationAttemptLog
    {
        return $this->logs()->create([
            'person_id' => $this->person_id,
            'event' => $event,
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
            'context' => $context,
            'logged_at' => now(),
        ]);
    }
}
