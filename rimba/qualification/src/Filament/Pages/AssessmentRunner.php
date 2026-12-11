<?php

namespace Rimba\Qualification\Filament\Pages;

use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Rimba\Qualification\Events\QualificationAttemptSubmitted;
use Rimba\Qualification\Models\QualificationAttempt;
use Rimba\Qualification\Models\QualificationTest;

class AssessmentRunner extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-play-circle';

    protected static string|\UnitEnum|null $navigationGroup = 'Operations Qualification';

    protected static ?string $navigationLabel = 'Assessment Runner';

    protected static ?int $navigationSort = 4;

    protected string $view = 'operations-qualification::filament.pages.assessment-runner';

    #[Locked]
    public ?int $selectedTestId = null;

    #[Locked]
    public ?int $activeAttemptId = null;

    #[Locked]
    public array $presentedQuestions = [];

    #[Locked]
    public string $assessmentType = 'multiple_choice';

    public array $answers = [];

    #[Locked]
    public ?array $lastResult = null;

    public function getAvailableTestsProperty()
    {
        return QualificationTest::query()
            ->where('is_active', true)
            ->orderBy('code')
            ->get();
    }

    public function startAssessment(int $testId): void
    {
        $test = QualificationTest::query()
            ->where('is_active', true)
            ->findOrFail($testId);

        $personId = $this->currentPersonId();
        $presented = $test->buildPresentedQuestions();
        abort_if($presented === [], 422, 'This assessment has no questions.');

        $attempt = QualificationAttempt::create([
            'qualification_test_id' => $test->id,
            'person_id' => $personId,
            'status' => 'in_progress',
            'presented_questions' => $presented,
            'started_at' => now(),
        ]);

        $attempt->logLifecycleEvent('launched', [
            'test_code' => $test->code,
            'question_count' => count($presented),
        ]);

        $this->selectedTestId = $test->id;
        $this->activeAttemptId = $attempt->id;
        $this->presentedQuestions = array_map(function (array $question): array {
            $question['options'] = array_map(function (array $option): array {
                unset($option['is_correct']);

                return $option;
            }, $question['options']);

            return $question;
        }, $presented);
        $this->assessmentType = $test->assessment_type;
        $this->answers = $this->assessmentType === 'multi_select'
            ? array_fill_keys(array_column($presented, 'question_key'), [])
            : [];
        $this->lastResult = null;
    }

    public function submitAssessment(): void
    {
        abort_unless($this->activeAttemptId, 422, 'No assessment is in progress.');

        $personId = $this->currentPersonId();

        $attempt = DB::transaction(function () use ($personId): QualificationAttempt {
            $attempt = QualificationAttempt::query()
                ->where('person_id', $personId)
                ->where('status', 'in_progress')
                ->lockForUpdate()
                ->findOrFail($this->activeAttemptId);

            $test = $attempt->test;
            abort_if(! $test, 422, 'The assessment is no longer available.');
            abort_if(
                $test->time_limit_minutes && now()->greaterThan($attempt->started_at->copy()->addMinutes($test->time_limit_minutes)),
                422,
                'The assessment time limit has expired.'
            );

            $attempt->update([
                'submitted_answers' => $this->answers,
                'submitted_at' => now(),
            ]);

            $attempt->logLifecycleEvent('submitted', [
                'answered_count' => count($this->answers),
            ]);

            QualificationAttemptSubmitted::dispatch($attempt);

            return $attempt->refresh();
        });

        $this->lastResult = [
            'attempt_code' => $attempt->attempt_code,
            'score' => $attempt->score,
            'is_passed' => $attempt->is_passed,
        ];

        $this->activeAttemptId = null;
        $this->presentedQuestions = [];

        Notification::make()
            ->title($attempt->is_passed ? 'Assessment Passed' : 'Assessment Failed')
            ->body("Attempt {$attempt->attempt_code} scored {$attempt->score}%.")
            ->{ $attempt->is_passed ? 'success' : 'danger' }()
            ->send();
    }

    public function clearResult(): void
    {
        $this->lastResult = null;
    }

    private function currentPersonId(): int|string
    {
        $user = Auth::user();
        abort_unless($user, 403);

        $personModel = config('operations-qualification.person_model');

        if ($user instanceof $personModel) {
            return $user->getKey();
        }

        $people = $personModel::query()
            ->where(config('operations-qualification.person_user_column', 'user_id'), $user->getAuthIdentifier())
            ->limit(2)
            ->get();

        abort_unless($people->count() === 1, 403, 'Your account must be linked to exactly one person.');

        return $people->first()->getKey();
    }
}
