<?php

namespace Rimba\Operation\Resources\PersonQualificationResource\Pages;

use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Rimba\Operation\Resources\PersonQualificationResource;

class EditPersonQualification extends EditRecord
{
    protected static string $resource = PersonQualificationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
