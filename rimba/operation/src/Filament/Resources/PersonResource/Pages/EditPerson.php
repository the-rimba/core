<?php

namespace Rimba\Operation\Filament\Resources\PersonResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Rimba\Operation\Filament\Resources\PersonResource;

class EditPerson extends EditRecord
{
    protected static string $resource = PersonResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
