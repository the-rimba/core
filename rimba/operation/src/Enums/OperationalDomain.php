<?php

namespace Rimba\Operation\Enums;

enum OperationalDomain: string
{
    case Production = 'production';
    case Maintenance = 'maintenance';
    case Quality = 'quality';
    case Inventory = 'inventory';
    case Engineering = 'engineering';
    case Ehs = 'ehs';
}
