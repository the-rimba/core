<?php

namespace Rimba\Operation\Resources\WorkOrderResource\Pages;

use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Rimba\Operation\Resources\WorkOrderResource;

class EditWorkOrder extends EditRecord
{
    protected static string $resource = WorkOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
