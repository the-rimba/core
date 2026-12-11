<?php

use App\Models\User;
use Database\Seeders\PanelRoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Rimba\Operation\Models\Person;
use Rimba\Qualification\Filament\Pages\AssessmentRunner;
use Rimba\Qualification\Models\QualificationAttempt;
use Rimba\Qualification\Models\QualificationTest;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    $this->seed(PanelRoleSeeder::class);
    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');
    Person::create(['employee_code' => 'OTHER', 'name' => 'Other', 'role_type' => 'operator']);
    $this->person = Person::create([
        'user_id' => $this->admin->id,
        'employee_code' => 'ADMIN',
        'name' => 'Admin',
        'role_type' => 'operator',
    ]);
    $this->assessment = QualificationTest::create([
        'code' => 'TEST',
        'title' => 'Test',
        'assessment_type' => 'multiple_choice',
        'passing_score' => 80,
        'is_active' => true,
        'questions' => [[
            'prompt' => 'Pick the correct answer',
            'options' => [
                ['label' => 'Correct', 'is_correct' => true],
                ['label' => 'Wrong', 'is_correct' => false],
            ],
        ]],
    ]);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs($this->admin);
});

test('assessments hide answer keys and grade the linked person', function () {
    $component = Livewire::test(AssessmentRunner::class)
        ->call('startAssessment', $this->assessment->id);

    $attempt = QualificationAttempt::firstOrFail();
    expect($attempt->person_id)->toBe($this->person->id)
        ->and($attempt->presented_questions[0]['options'][0])->toHaveKey('is_correct')
        ->and($component->get('presentedQuestions')[0]['options'][0])->not->toHaveKey('is_correct');

    $component->set('answers.q_0', 'opt_0')
        ->call('submitAssessment')
        ->assertSet('lastResult.is_passed', true);

    expect($attempt->fresh()->score)->toBe('100.00')
        ->and($attempt->fresh()->result->person_id)->toBe($this->person->id);
});

test('multi select assessments accept multiple answers', function () {
    $questions = $this->assessment->questions;
    $questions[0]['options'][1]['is_correct'] = true;
    $this->assessment->update(['assessment_type' => 'multi_select', 'questions' => $questions]);

    Livewire::test(AssessmentRunner::class)
        ->call('startAssessment', $this->assessment->id)
        ->assertSeeHtml('type="checkbox"')
        ->set('answers.q_0', ['opt_0', 'opt_1'])
        ->call('submitAssessment')
        ->assertSet('lastResult.is_passed', true);
});

test('incorrect answers do not issue qualifications', function () {
    Livewire::test(AssessmentRunner::class)
        ->call('startAssessment', $this->assessment->id)
        ->set('answers.q_0', 'opt_1')
        ->call('submitAssessment')
        ->assertSet('lastResult.is_passed', false);

    expect(QualificationAttempt::firstOrFail()->result)->toBeNull();
});

test('attempt identifiers cannot be changed by clients', function () {
    Livewire::test(AssessmentRunner::class)
        ->call('startAssessment', $this->assessment->id)
        ->set('activeAttemptId', 999);
})->throws(CannotUpdateLockedPropertyException::class);

test('an attempt cannot be submitted by another person', function () {
    $component = Livewire::test(AssessmentRunner::class)
        ->call('startAssessment', $this->assessment->id);

    $other = User::factory()->create();
    $other->assignRole('admin');
    Person::create(['user_id' => $other->id, 'employee_code' => 'NEW', 'name' => 'New', 'role_type' => 'operator']);
    $this->actingAs($other);

    $component->call('submitAssessment')->assertNotFound();
    expect(QualificationAttempt::firstOrFail()->status)->toBe('in_progress');
});

test('expired attempts cannot be submitted', function () {
    $this->assessment->update(['time_limit_minutes' => 5]);
    $component = Livewire::test(AssessmentRunner::class)
        ->call('startAssessment', $this->assessment->id);

    $this->travel(6)->minutes();
    $component->call('submitAssessment')->assertStatus(422);
    expect(QualificationAttempt::firstOrFail()->status)->toBe('in_progress');
});

test('completed attempts cannot be submitted again', function () {
    $component = Livewire::test(AssessmentRunner::class)
        ->call('startAssessment', $this->assessment->id);
    QualificationAttempt::firstOrFail()->update(['status' => 'passed']);

    $component->call('submitAssessment')->assertNotFound();
});

test('a configured user person model can still take assessments', function () {
    config()->set('operations-qualification.person_model', User::class);

    Livewire::test(AssessmentRunner::class)
        ->call('startAssessment', $this->assessment->id);

    expect(QualificationAttempt::firstOrFail()->person_id)->toBe($this->admin->id);
});

test('assessments require exactly one linked person', function (bool $duplicate) {
    if ($duplicate) {
        Person::create(['user_id' => $this->admin->id, 'employee_code' => 'DUP', 'name' => 'Duplicate', 'role_type' => 'operator']);
    } else {
        $this->person->update(['user_id' => null]);
    }

    Livewire::test(AssessmentRunner::class)
        ->call('startAssessment', $this->assessment->id)
        ->assertForbidden();

    expect(QualificationAttempt::count())->toBe(0);
})->with([false, true]);

test('assessments without questions cannot be started', function () {
    $this->assessment->update(['questions' => []]);
    Livewire::test(AssessmentRunner::class)
        ->call('startAssessment', $this->assessment->id)
        ->assertStatus(422);
});
