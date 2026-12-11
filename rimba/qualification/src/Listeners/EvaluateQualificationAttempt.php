<?php

namespace Rimba\Qualification\Listeners;

use LogicException;
use Rimba\Qualification\Events\QualificationAttemptSubmitted;
use Rimba\Qualification\Models\QualificationTestResult;

class EvaluateQualificationAttempt
{
    public function handle(QualificationAttemptSubmitted $event): void
    {
        $attempt = $event->attempt->fresh(['test']);
        $test = $attempt->test;

        if (! $test) {
            throw new LogicException('The qualification attempt has no available test.');
        }

        $presented = $attempt->presented_questions ?? [];
        $answers = $attempt->submitted_answers ?? [];

        $totalPoints = 0;
        $earnedPoints = 0;

        foreach ($presented as $question) {
            $qKey = $question['question_key'] ?? null;
            $points = (int) ($question['points'] ?? 1);
            $totalPoints += $points;

            if (! $qKey) {
                continue;
            }

            $correctKeys = collect($question['options'] ?? [])
                ->filter(fn (array $opt) => (bool) ($opt['is_correct'] ?? false))
                ->pluck('option_key')
                ->sort()
                ->values()
                ->all();

            $selectedRaw = $answers[$qKey] ?? [];
            $selectedKeys = collect(is_array($selectedRaw) ? $selectedRaw : [$selectedRaw])
                ->filter()
                ->sort()
                ->values()
                ->all();

            if (! empty($correctKeys) && $correctKeys === $selectedKeys) {
                $earnedPoints += $points;
            }
        }

        $score = $totalPoints > 0
            ? round(($earnedPoints / $totalPoints) * 100, 2)
            : 0.00;

        $passed = $score >= $test->passing_score;

        $attempt->update([
            'status' => $passed ? 'passed' : 'failed',
            'score' => $score,
            'is_passed' => $passed,
            'submitted_at' => $attempt->submitted_at ?? now(),
        ]);

        $attempt->logLifecycleEvent('evaluated', [
            'earned_points' => $earnedPoints,
            'total_points' => $totalPoints,
            'score' => $score,
            'passed' => $passed,
        ]);

        if ($passed) {
            $expiresAt = $test->validity_days
                ? now()->addDays($test->validity_days)
                : null;

            QualificationTestResult::updateOrCreate(
                [
                    'qualification_test_id' => $test->id,
                    'person_id' => $attempt->person_id,
                ],
                [
                    'qualification_attempt_id' => $attempt->id,
                    'status' => 'qualified',
                    'score' => $score,
                    'qualified_at' => now(),
                    'expires_at' => $expiresAt,
                ]
            );
        }
    }
}
