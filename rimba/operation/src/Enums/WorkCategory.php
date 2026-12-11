<?php

namespace Rimba\Operation\Enums;

use Filament\Support\Contracts\HasLabel;

enum WorkCategory: string implements HasLabel
{
    case Production = 'production';
    case Maintenance = 'maintenance';
    case Calibration = 'calibration';
    case Quality = 'quality';

    public function getLabel(): string
    {
        return match ($this) {
            self::Production => 'Production',
            self::Maintenance => 'Maintenance',
            self::Calibration => 'Calibration',
            self::Quality => 'Quality Inspection',
        };
    }
}
