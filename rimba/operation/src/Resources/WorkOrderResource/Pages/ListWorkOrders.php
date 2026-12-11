<?php

namespace Rimba\Operation\Resources\WorkOrderResource\Pages;

use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Rimba\Operation\Resources\WorkOrderResource;

class ListWorkOrders extends ListRecords
{
    protected static string $resource = WorkOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
