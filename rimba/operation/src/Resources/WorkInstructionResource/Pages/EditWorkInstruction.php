<?php

namespace Rimba\Operation\Resources\WorkInstructionResource\Pages;

use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Rimba\Operation\Resources\WorkInstructionResource;

class EditWorkInstruction extends EditRecord
{
    protected static string $resource = WorkInstructionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
