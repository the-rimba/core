<?php

namespace Rimba\Qualification\Filament\Widgets;

use Filament\Widgets\Widget;
use Rimba\Qualification\Models\QualificationTest;
use Rimba\Qualification\Models\QualificationTestResult;

class CompetencyMatrixWidget extends Widget
{
    protected string $view = 'operations-qualification::filament.widgets.competency-matrix-widget';

    protected int|string|array $columnSpan = 'full';

    public function getMatrixData(): array
    {
        $tests = QualificationTest::query()
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        $personModel = config('operations-qualification.person_model');
        $personnel = $personModel::query()
            ->orderBy('name')
            ->limit(50)
            ->get();

        $results = QualificationTestResult::query()
            ->whereIn('person_id', $personnel->pluck('id'))
            ->whereIn('qualification_test_id', $tests->pluck('id'))
            ->get()
            ->groupBy(fn (QualificationTestResult $r) => "{$r->person_id}:{$r->qualification_test_id}");

        $rows = [];
        foreach ($personnel as $person) {
            $cells = [];
            foreach ($tests as $test) {
                /** @var QualificationTestResult|null $result */
                $result = $results->get("{$person->id}:{$test->id}")?->first();
                $cells[$test->id] = [
                    'status' => $result ? $result->computedStatus() : 'not_qualified',
                    'score' => $result?->score,
                    'expires_at' => $result?->expires_at?->format('Y-m-d'),
                    'certificate_code' => $result?->certificate_code,
                ];
            }

            $rows[] = [
                'person_id' => $person->id,
                'person_name' => $person->name,
                'cells' => $cells,
            ];
        }

        return [
            'tests' => $tests,
            'rows' => $rows,
        ];
    }
}
