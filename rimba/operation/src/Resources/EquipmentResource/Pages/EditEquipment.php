<?php

namespace Rimba\Operation\Resources\EquipmentResource\Pages;

use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Rimba\Operation\Resources\EquipmentResource;

class EditEquipment extends EditRecord
{
    protected static string $resource = EquipmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
