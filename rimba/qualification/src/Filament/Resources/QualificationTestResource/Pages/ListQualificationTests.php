<?php

namespace Rimba\Qualification\Filament\Resources\QualificationTestResource\Pages;

use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Rimba\Qualification\Filament\Resources\QualificationTestResource;

class ListQualificationTests extends ListRecords
{
    protected static string $resource = QualificationTestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
