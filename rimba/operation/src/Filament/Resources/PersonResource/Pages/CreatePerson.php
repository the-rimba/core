<?php

namespace Rimba\Operation\Filament\Resources\PersonResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Rimba\Operation\Filament\Resources\PersonResource;

class CreatePerson extends CreateRecord
{
    protected static string $resource = PersonResource::class;
}
