<?php

namespace Rimba\Operation\Resources\AssetResource\Pages;

use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Rimba\Operation\Resources\AssetResource;

class ListAssets extends ListRecords
{
    protected static string $resource = AssetResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
