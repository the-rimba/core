<?php

namespace Rimba\Operation\Models;

use Rimba\Operation\Enums\OperationalDomain;
use Rimba\Operation\Enums\RoleTier;
use Spatie\Permission\Models\Role;

class OperationsRole extends Role
{
    protected $fillable = [
        'name',
        'guard_name',
        'team_id',
        'tier',
        'domain',
        'anchor_type',
        'display_name',
    ];

    protected function casts(): array
    {
        return [
            'tier' => RoleTier::class,
            'domain' => OperationalDomain::class,
        ];
    }
}
