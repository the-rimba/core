<?php

namespace Rimba\Operation;

use Filament\Contracts\Plugin;
use Filament\Panel;
use Rimba\Operation\Resources\AssetResource;
use Rimba\Operation\Resources\EquipmentResource;
use Rimba\Operation\Resources\PersonQualificationResource;
use Rimba\Operation\Resources\WorkInstructionResource;
use Rimba\Operation\Resources\WorkOrderResource;

class OperationsFilamentPlugin implements Plugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    public function getId(): string
    {
        return 'rimba-operations-filament';
    }

    public function register(Panel $panel): void
    {
        $panel->resources([
            EquipmentResource::class,
            AssetResource::class,
            WorkInstructionResource::class,
            WorkOrderResource::class,
            PersonQualificationResource::class,
        ]);
    }

    public function boot(Panel $panel): void
    {
        //
    }
}
