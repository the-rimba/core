<?php

namespace Rimba\Operation\Support;

use Rimba\Operation\Enums\ActionVerb;
use Rimba\Operation\Enums\Isa95Resource;
use Rimba\Operation\Enums\OperationalDomain;
use Rimba\Operation\Enums\RoleTier;

final class RolePermissionMatrix
{
    /**
     * Generates all 56 canonical verb.resource permissions.
     *
     * @return array<int, array{name: string, verb: string, resource: string}>
     */
    public static function allPermissions(): array
    {
        $permissions = [];

        foreach (ActionVerb::cases() as $verb) {
            foreach (Isa95Resource::cases() as $resource) {
                $permissions[] = [
                    'name' => "{$verb->value}.{$resource->value}",
                    'verb' => $verb->value,
                    'resource' => $resource->value,
                ];
            }
        }

        return $permissions;
    }

    /**
     * Complete 27-role catalog mapped to tier, domain, anchor, and permissions.
     *
     * @return array<int, array{
     *     slug: string,
     *     display_name: string,
     *     tier: RoleTier,
     *     domain: OperationalDomain,
     *     anchor: string,
     *     permissions: array<int, string>
     * }>
     */
    public static function catalog(): array
    {
        return [
            // --- 1. OPERATOR TIER ---
            [
                'slug' => 'production-machine-operator',
                'display_name' => 'Production / Machine Operator',
                'tier' => RoleTier::Operator,
                'domain' => OperationalDomain::Production,
                'anchor' => 'eq',
                'permissions' => ['view.eq', 'operate.eq', 'view.ops', 'execute.ops', 'view.mat', 'view.gov'],
            ],
            [
                'slug' => 'assembly-line-operator',
                'display_name' => 'Assembly / Line Operator',
                'tier' => RoleTier::Operator,
                'domain' => OperationalDomain::Production,
                'anchor' => 'eq',
                'permissions' => ['view.eq', 'operate.eq', 'view.ops', 'execute.ops', 'view.gov'],
            ],
            [
                'slug' => 'packaging-labeling-operator',
                'display_name' => 'Packaging / Labeling Operator',
                'tier' => RoleTier::Operator,
                'domain' => OperationalDomain::Production,
                'anchor' => 'eq',
                'permissions' => ['view.eq', 'operate.eq', 'view.ops', 'execute.ops', 'view.mat', 'view.gov'],
            ],
            [
                'slug' => 'material-handler-water-spider',
                'display_name' => 'Material Handler / Water Spider',
                'tier' => RoleTier::Operator,
                'domain' => OperationalDomain::Inventory,
                'anchor' => 'mat',
                'permissions' => ['view.mat', 'execute.mat', 'view.eq', 'view.ops'],
            ],
            [
                'slug' => 'warehouse-forklift-operator',
                'display_name' => 'Warehouse / Forklift Operator',
                'tier' => RoleTier::Operator,
                'domain' => OperationalDomain::Inventory,
                'anchor' => 'mat',
                'permissions' => ['view.mat', 'execute.mat', 'operate.asset', 'view.ops'],
            ],
            [
                'slug' => 'line-leader-senior-operator',
                'display_name' => 'Line Leader / Senior Operator',
                'tier' => RoleTier::Operator,
                'domain' => OperationalDomain::Production,
                'anchor' => 'eq',
                'permissions' => ['view.eq', 'operate.eq', 'view.ops', 'execute.ops', 'verify.ops', 'view.pers', 'view.gov'],
            ],

            // --- 2. TECHNICIAN TIER ---
            [
                'slug' => 'maintenance-technician',
                'display_name' => 'Maintenance Technician',
                'tier' => RoleTier::Technician,
                'domain' => OperationalDomain::Maintenance,
                'anchor' => 'asset',
                'permissions' => ['view.asset', 'execute.asset', 'operate.asset', 'view.eq', 'view.mat', 'view.gov'],
            ],
            [
                'slug' => 'calibration-instrumentation-tech',
                'display_name' => 'Calibration / Instrumentation Tech',
                'tier' => RoleTier::Technician,
                'domain' => OperationalDomain::Quality,
                'anchor' => 'asset',
                'permissions' => ['view.asset', 'execute.asset', 'verify.asset', 'view.qual', 'view.gov'],
            ],
            [
                'slug' => 'tooling-die-mold-setter',
                'display_name' => 'Tooling / Die / Mold Setter',
                'tier' => RoleTier::Technician,
                'domain' => OperationalDomain::Production,
                'anchor' => 'asset',
                'permissions' => ['view.asset', 'execute.asset', 'view.eq', 'operate.eq', 'view.ops', 'view.gov'],
            ],
            [
                'slug' => 'qc-inspector-lab-technician',
                'display_name' => 'QC Inspector / Lab Technician',
                'tier' => RoleTier::Technician,
                'domain' => OperationalDomain::Quality,
                'anchor' => 'qual',
                'permissions' => ['view.qual', 'execute.qual', 'verify.qual', 'view.mat', 'view.ops', 'view.gov'],
            ],
            [
                'slug' => 'controls-automation-technician',
                'display_name' => 'Controls / Automation Technician',
                'tier' => RoleTier::Technician,
                'domain' => OperationalDomain::Maintenance,
                'anchor' => 'asset',
                'permissions' => ['view.asset', 'execute.asset', 'operate.asset', 'view.eq', 'author.asset', 'view.gov'],
            ],

            // --- 3. ENGINEER TIER ---
            [
                'slug' => 'process-manufacturing-engineer',
                'display_name' => 'Process / Manufacturing Engineer',
                'tier' => RoleTier::Engineer,
                'domain' => OperationalDomain::Engineering,
                'anchor' => 'ops',
                'permissions' => ['view.ops', 'author.ops', 'view.eq', 'author.eq', 'view.gov', 'author.gov', 'view.mat'],
            ],
            [
                'slug' => 'product-design-engineer',
                'display_name' => 'Product / Design Engineer',
                'tier' => RoleTier::Engineer,
                'domain' => OperationalDomain::Engineering,
                'anchor' => 'mat',
                'permissions' => ['view.mat', 'author.mat', 'view.qual', 'author.qual', 'view.gov', 'author.gov'],
            ],
            [
                'slug' => 'quality-assurance-engineer',
                'display_name' => 'Quality Assurance (QA) Engineer',
                'tier' => RoleTier::Engineer,
                'domain' => OperationalDomain::Quality,
                'anchor' => 'qual',
                'permissions' => ['view.qual', 'author.qual', 'verify.qual', 'view.ops', 'view.gov', 'author.gov'],
            ],
            [
                'slug' => 'reliability-maintenance-engineer',
                'display_name' => 'Reliability / Maintenance Engineer',
                'tier' => RoleTier::Engineer,
                'domain' => OperationalDomain::Maintenance,
                'anchor' => 'asset',
                'permissions' => ['view.asset', 'author.asset', 'plan.asset', 'view.eq', 'view.gov', 'author.gov'],
            ],
            [
                'slug' => 'industrial-ie-engineer',
                'display_name' => 'Industrial / IE Engineer',
                'tier' => RoleTier::Engineer,
                'domain' => OperationalDomain::Engineering,
                'anchor' => 'eq',
                'permissions' => ['view.eq', 'author.eq', 'plan.eq', 'view.ops', 'author.ops', 'view.gov'],
            ],

            // --- 4. OFFICER TIER ---
            [
                'slug' => 'document-control-officer',
                'display_name' => 'Document Control Officer',
                'tier' => RoleTier::Officer,
                'domain' => OperationalDomain::Quality,
                'anchor' => 'gov',
                'permissions' => ['view.gov', 'author.gov', 'verify.gov', 'approve.gov', 'administer.gov'],
            ],
            [
                'slug' => 'production-planner-scheduler',
                'display_name' => 'Production Planner / Scheduler',
                'tier' => RoleTier::Officer,
                'domain' => OperationalDomain::Production,
                'anchor' => 'ops',
                'permissions' => ['view.ops', 'plan.ops', 'view.eq', 'plan.eq', 'view.mat', 'view.pers'],
            ],
            [
                'slug' => 'inventory-material-control-officer',
                'display_name' => 'Inventory / Material Control Officer',
                'tier' => RoleTier::Officer,
                'domain' => OperationalDomain::Inventory,
                'anchor' => 'mat',
                'permissions' => ['view.mat', 'plan.mat', 'verify.mat', 'administer.mat', 'view.ops'],
            ],
            [
                'slug' => 'ehs-officer',
                'display_name' => 'EHS Officer',
                'tier' => RoleTier::Officer,
                'domain' => OperationalDomain::Ehs,
                'anchor' => 'gov',
                'permissions' => ['view.gov', 'author.gov', 'verify.gov', 'approve.gov', 'view.qual', 'author.qual', 'view.eq'],
            ],
            [
                'slug' => 'training-competency-officer',
                'display_name' => 'Training & Competency Officer',
                'tier' => RoleTier::Officer,
                'domain' => OperationalDomain::Ehs,
                'anchor' => 'pers',
                'permissions' => ['view.pers', 'author.pers', 'verify.pers', 'approve.pers', 'administer.pers', 'view.gov'],
            ],
            [
                'slug' => 'compliance-regulatory-officer',
                'display_name' => 'Compliance / Regulatory Officer',
                'tier' => RoleTier::Officer,
                'domain' => OperationalDomain::Quality,
                'anchor' => 'gov',
                'permissions' => ['view.gov', 'verify.gov', 'view.qual', 'verify.qual', 'view.ops', 'view.mat', 'view.pers'],
            ],

            // --- 5. MANAGER TIER ---
            [
                'slug' => 'production-operations-manager',
                'display_name' => 'Production / Operations Manager',
                'tier' => RoleTier::Manager,
                'domain' => OperationalDomain::Production,
                'anchor' => 'ops',
                'permissions' => ['view.ops', 'plan.ops', 'approve.ops', 'administer.ops', 'view.eq', 'approve.eq', 'view.pers', 'approve.pers'],
            ],
            [
                'slug' => 'maintenance-facilities-manager',
                'display_name' => 'Maintenance & Facilities Manager',
                'tier' => RoleTier::Manager,
                'domain' => OperationalDomain::Maintenance,
                'anchor' => 'asset',
                'permissions' => ['view.asset', 'plan.asset', 'approve.asset', 'administer.asset', 'view.eq', 'approve.eq', 'view.pers'],
            ],
            [
                'slug' => 'quality-manager',
                'display_name' => 'Quality Manager',
                'tier' => RoleTier::Manager,
                'domain' => OperationalDomain::Quality,
                'anchor' => 'qual',
                'permissions' => ['view.qual', 'verify.qual', 'approve.qual', 'administer.qual', 'approve.mat', 'approve.gov'],
            ],
            [
                'slug' => 'engineering-manager',
                'display_name' => 'Engineering Manager',
                'tier' => RoleTier::Manager,
                'domain' => OperationalDomain::Engineering,
                'anchor' => 'gov',
                'permissions' => ['view.ops', 'approve.ops', 'view.mat', 'approve.mat', 'view.eq', 'approve.eq', 'approve.gov'],
            ],
            [
                'slug' => 'supply-chain-warehouse-manager',
                'display_name' => 'Supply Chain / Warehouse Manager',
                'tier' => RoleTier::Manager,
                'domain' => OperationalDomain::Inventory,
                'anchor' => 'mat',
                'permissions' => ['view.mat', 'plan.mat', 'approve.mat', 'administer.mat', 'view.ops', 'view.pers'],
            ],
        ];
    }
}
