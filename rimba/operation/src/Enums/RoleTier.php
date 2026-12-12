<?php

namespace Rimba\Operation\Enums;

enum RoleTier: string
{
    case Operator = 'operator';
    case Technician = 'technician';
    case Engineer = 'engineer';
    case Officer = 'officer';
    case Manager = 'manager';
    case Executive = 'executive';
    case Supervisor = 'supervisor';
    case Specialist = 'specialist';
}
