<?php

namespace Rimba\Operation\Filament\Resources\ProcessResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Rimba\Operation\Filament\Resources\ProcessResource;

class EditProcess extends EditRecord
{
    protected static string $resource = ProcessResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
