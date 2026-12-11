<?php

namespace Rimba\Operation\Resources\EquipmentResource\Pages;

use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Rimba\Operation\Resources\EquipmentResource;

class ListEquipment extends ListRecords
{
    protected static string $resource = EquipmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
