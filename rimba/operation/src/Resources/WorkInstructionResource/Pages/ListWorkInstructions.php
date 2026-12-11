<?php

namespace Rimba\Operation\Resources\WorkInstructionResource\Pages;

use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Rimba\Operation\Resources\WorkInstructionResource;

class ListWorkInstructions extends ListRecords
{
    protected static string $resource = WorkInstructionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
