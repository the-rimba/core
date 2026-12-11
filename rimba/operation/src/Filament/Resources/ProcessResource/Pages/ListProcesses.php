<?php

namespace Rimba\Operation\Filament\Resources\ProcessResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Rimba\Operation\Filament\Resources\ProcessResource;

class ListProcesses extends ListRecords
{
    protected static string $resource = ProcessResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
