<?php

namespace Rimba\Operation\Filament;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Rimba\Operation\Filament\Resources\AssetResource;
use Rimba\Operation\Filament\Resources\EquipmentResource;
use Rimba\Operation\Filament\Resources\MaterialResource;
use Rimba\Operation\Filament\Resources\PersonResource;
use Rimba\Operation\Filament\Resources\ProcessResource;
use Rimba\Operation\Filament\Resources\ProductResource;
use Rimba\Operation\Filament\Resources\TaskAssignmentResource;
use Rimba\Operation\Filament\Resources\WorkInstructionResource;

class OperationsCorePlugin implements Plugin
{
    public function getId(): string
    {
        return 'rimba-operations-core';
    }

    public function register(Panel $panel): void
    {
        $panel->resources([
            EquipmentResource::class,
            AssetResource::class,
            ProductResource::class,
            MaterialResource::class,
            ProcessResource::class,
            WorkInstructionResource::class,
            PersonResource::class,
            TaskAssignmentResource::class,
        ]);
    }

    public function boot(Panel $panel): void {}

    public static function make(): static
    {
        return app(static::class);
    }
}
