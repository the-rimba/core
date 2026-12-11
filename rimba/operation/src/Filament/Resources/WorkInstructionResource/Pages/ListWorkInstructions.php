<?php

namespace Rimba\Operation\Filament\Resources\WorkInstructionResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Rimba\Operation\Filament\Resources\WorkInstructionResource;

class ListWorkInstructions extends ListRecords
{
    protected static string $resource = WorkInstructionResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
