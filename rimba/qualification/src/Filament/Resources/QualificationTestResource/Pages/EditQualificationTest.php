<?php

namespace Rimba\Qualification\Filament\Resources\QualificationTestResource\Pages;

use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Rimba\Qualification\Filament\Resources\QualificationTestResource;

class EditQualificationTest extends EditRecord
{
    protected static string $resource = QualificationTestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
