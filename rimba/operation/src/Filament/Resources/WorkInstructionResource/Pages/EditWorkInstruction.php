<?php

namespace Rimba\Operation\Filament\Resources\WorkInstructionResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Rimba\Operation\Filament\Resources\WorkInstructionResource;

class EditWorkInstruction extends EditRecord
{
    protected static string $resource = WorkInstructionResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
