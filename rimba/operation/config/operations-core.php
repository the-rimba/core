<?php

use Rimba\Operation\Models\Asset;
use Rimba\Operation\Models\AssetModel;
use Rimba\Operation\Models\Equipment;
use Rimba\Operation\Models\HierarchyScope;
use Rimba\Operation\Models\JobRole;
use Rimba\Operation\Models\Material;
use Rimba\Operation\Models\PersonQualification;
use Rimba\Operation\Models\ProcessSegment;
use Rimba\Operation\Models\Specification;
use Rimba\Operation\Models\WorkInstruction;
use Rimba\Operation\Models\WorkOrder;

return [
    'guard_name' => 'web',

    /*
     * Enable Spatie Permission v8 team/org-unit scoping when seeding roles.
     */
    'teams_enabled' => false,

    /*
     * Map ISA-95 resource codes to Eloquent anchor classes.
     */
    'anchors' => [
        'eq' => Equipment::class,
        'asset' => Asset::class,
        'mat' => Material::class,
        'ops' => WorkOrder::class,
        'qual' => Specification::class,
        'pers' => PersonQualification::class,
        'gov' => WorkInstruction::class,
    ],

    /*
     * Additional models sharing an ISA-95 resource code for automatic Gate::policy resolution.
     */
    'additional_policy_models' => [
        AssetModel::class => 'asset',
        ProcessSegment::class => 'ops',
        HierarchyScope::class => 'eq',
        JobRole::class => 'pers',
    ],
];
