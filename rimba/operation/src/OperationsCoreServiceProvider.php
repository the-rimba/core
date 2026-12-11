<?php

namespace Rimba\Operation;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Rimba\Operation\Enums\Isa95Resource;
use Rimba\Operation\Policies\OperationsResourcePolicy;

class OperationsCoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/operations-core.php', 'operations-core');
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

        $models = array_flip(config('operations-core.anchors', []))
            + config('operations-core.additional_policy_models', []);

        foreach ($models as $model => $code) {
            $policy = 'rimba.operations-policy.'.$code;
            $this->app->bind($policy, fn () => new OperationsResourcePolicy(Isa95Resource::from($code)));
            Gate::policy($model, $policy);
        }

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/operations-core.php' => config_path('operations-core.php'),
            ], 'operations-core-config');
        }
    }
}
