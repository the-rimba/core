<?php

namespace Rimba\Qualification;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Rimba\Qualification\Filament\Pages\AssessmentRunner;
use Rimba\Qualification\Filament\Resources\QualificationAttemptResource;
use Rimba\Qualification\Filament\Resources\QualificationTestResource;
use Rimba\Qualification\Filament\Resources\QualificationTestResultResource;
use Rimba\Qualification\Filament\Widgets\CompetencyMatrixWidget;

class OperationsQualificationPlugin implements Plugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'rimba-operations-qualification';
    }

    public function register(Panel $panel): void
    {
        $panel
            ->resources([
                QualificationTestResource::class,
                QualificationAttemptResource::class,
                QualificationTestResultResource::class,
            ])
            ->pages([
                AssessmentRunner::class,
            ])
            ->widgets([
                CompetencyMatrixWidget::class,
            ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
