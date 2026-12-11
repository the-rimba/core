<?php

namespace Rimba\Qualification\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class QualificationTest extends Model
{
    use HasFactory;
    use LogsActivity;
    use SoftDeletes;

    protected $fillable = [
        'code',
        'title',
        'description',
        'assessment_type',
        'schema_definition',
        'questions',
        'is_questions_shuffleable',
        'is_answers_shuffleable',
        'passing_score',
        'time_limit_minutes',
        'validity_days',
        'is_active',
    ];

    protected $casts = [
        'schema_definition' => 'array',
        'questions' => 'array',
        'is_questions_shuffleable' => 'boolean',
        'is_answers_shuffleable' => 'boolean',
        'passing_score' => 'integer',
        'time_limit_minutes' => 'integer',
        'validity_days' => 'integer',
        'is_active' => 'boolean',
    ];

    public function getTable(): string
    {
        return config('operations-qualification.table_prefix', 'oq_').'qualification_tests';
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName(config('operations-qualification.activity_log_name', 'operations_qualification'))
            ->logOnly([
                'code',
                'title',
                'assessment_type',
                'passing_score',
                'validity_days',
                'is_questions_shuffleable',
                'is_answers_shuffleable',
                'is_active',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(QualificationAttempt::class, 'qualification_test_id');
    }

    public function results(): HasMany
    {
        return $this->hasMany(QualificationTestResult::class, 'qualification_test_id');
    }

    public function buildPresentedQuestions(): array
    {
        $questions = collect($this->questions ?? [])->values()->map(function (array $q, int $idx) {
            $options = collect($q['options'] ?? [])->values()->map(function (array $opt, int $oIdx) {
                return [
                    'option_key' => $opt['id'] ?? 'opt_'.$oIdx,
                    'label' => $opt['label'] ?? '',
                    'is_correct' => (bool) ($opt['is_correct'] ?? false),
                ];
            });

            if ($this->is_answers_shuffleable) {
                $options = $options->shuffle()->values();
            }

            return [
                'question_key' => $q['id'] ?? 'q_'.$idx,
                'prompt' => $q['prompt'] ?? '',
                'media_entry' => $q['media_entry'] ?? null,
                'points' => (int) ($q['points'] ?? 1),
                'options' => $options->all(),
            ];
        });

        if ($this->is_questions_shuffleable) {
            $questions = $questions->shuffle()->values();
        }

        return $questions->all();
    }
}
