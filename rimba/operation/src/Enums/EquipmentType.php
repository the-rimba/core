<?php

namespace Rimba\Operation\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum EquipmentType: string implements HasColor, HasLabel
{
    case Site = 'site';
    case Line = 'line';
    case WorkStation = 'work_station';

    public function getLabel(): string
    {
        return match ($this) {
            self::Site => 'Site / Plant',
            self::Line => 'Line / Work Center',
            self::WorkStation => 'Work Station',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Site => 'primary',
            self::Line => 'info',
            self::WorkStation => 'success',
        };
    }
}
