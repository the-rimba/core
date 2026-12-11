<?php

namespace Rimba\Operation\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum AssetStatus: string implements HasColor, HasLabel
{
    case Operational = 'operational';
    case Maintenance = 'maintenance';
    case CalibrationDue = 'calibration_due';
    case Quarantined = 'quarantined';
    case Retired = 'retired';

    public function getLabel(): string
    {
        return match ($this) {
            self::Operational => 'Operational',
            self::Maintenance => 'In Maintenance',
            self::CalibrationDue => 'Calibration Due',
            self::Quarantined => 'Quarantined',
            self::Retired => 'Retired',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Operational => 'success',
            self::Maintenance => 'warning',
            self::CalibrationDue => 'danger',
            self::Quarantined => 'danger',
            self::Retired => 'gray',
        };
    }
}
