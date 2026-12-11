<?php

namespace Rimba\Operation\Resources\WorkOrderResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Rimba\Operation\Resources\WorkOrderResource;

class CreateWorkOrder extends CreateRecord
{
    protected static string $resource = WorkOrderResource::class;
}
