<?php

namespace Rimba\Qualification;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Rimba\Qualification\Events\QualificationAttemptSubmitted;
use Rimba\Qualification\Listeners\EvaluateQualificationAttempt;

class OperationsQualificationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../config/operations-qualification.php',
            'operations-qualification'
        );
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/operations-qualification.php' => config_path('operations-qualification.php'),
        ], 'operations-qualification-config');

        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'operations-qualification');

        Event::listen(
            QualificationAttemptSubmitted::class,
            EvaluateQualificationAttempt::class
        );
    }
}
