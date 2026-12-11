<?php

namespace Rimba\Operation\Resources\PersonQualificationResource\Pages;

use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Rimba\Operation\Resources\PersonQualificationResource;

class ListPersonQualifications extends ListRecords
{
    protected static string $resource = PersonQualificationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
