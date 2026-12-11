<?php

namespace Rimba\Qualification\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class QualificationTestResult extends Model
{
    use LogsActivity;

    protected $fillable = [
        'certificate_code',
        'qualification_test_id',
        'qualification_attempt_id',
        'person_id',
        'status',
        'score',
        'qualified_at',
        'expires_at',
        'verified_by_id',
        'remarks',
    ];

    protected $casts = [
        'score' => 'decimal:2',
        'qualified_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $result) {
            if (empty($result->certificate_code)) {
                $result->certificate_code = 'CERT-'.strtoupper(Str::random(8));
            }
        });
    }

    public function getTable(): string
    {
        return config('operations-qualification.table_prefix', 'oq_').'qualification_test_results';
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName(config('operations-qualification.activity_log_name', 'operations_qualification'))
            ->logOnly(['certificate_code', 'status', 'score', 'qualified_at', 'expires_at', 'verified_by_id'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function test(): BelongsTo
    {
        return $this->belongsTo(QualificationTest::class, 'qualification_test_id');
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(QualificationAttempt::class, 'qualification_attempt_id');
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(config('operations-qualification.person_model'), 'person_id');
    }

    public function computedStatus(): string
    {
        if ($this->status === 'revoked') {
            return 'revoked';
        }

        if ($this->expires_at === null) {
            return 'valid';
        }

        if ($this->expires_at->isPast()) {
            return 'expired';
        }

        $warningDays = (int) config('operations-qualification.expiring_soon_days', 30);
        if ($this->expires_at->lte(now()->addDays($warningDays))) {
            return 'expiring_soon';
        }

        return 'valid';
    }
}
