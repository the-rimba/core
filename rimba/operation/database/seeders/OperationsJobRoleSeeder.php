<?php

namespace Rimba\Operation\Database\Seeders;

use Illuminate\Database\Seeder;
use Rimba\Operation\Models\JobRole;
use Rimba\Operation\Models\OperationsRole;
use Rimba\Operation\Support\RolePermissionMatrix;
use Spatie\Permission\PermissionRegistrar;

class OperationsJobRoleSeeder extends Seeder
{
    public function run(?int $teamId = null): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $guard = config('operations-core.guard_name', 'web');
        $teamsEnabled = config('operations-core.teams_enabled', true);

        if ($teamsEnabled && $teamId !== null) {
            setPermissionsTeamId($teamId);
        }

        foreach (RolePermissionMatrix::catalog() as $definition) {
            JobRole::updateOrCreate(
                ['slug' => $definition['slug']],
                [
                    'name' => $definition['display_name'],
                    'tier' => $definition['tier']->value,
                    'domain' => $definition['domain']->value,
                    'anchor_type' => $definition['anchor'],
                ]
            );

            $lookup = [
                'name' => $definition['slug'],
                'guard_name' => $guard,
            ];

            if ($teamsEnabled) {
                $lookup['team_id'] = $teamId;
            }

            /** @var OperationsRole $role */
            $role = OperationsRole::updateOrCreate(
                $lookup,
                [
                    'tier' => $definition['tier']->value,
                    'domain' => $definition['domain']->value,
                    'anchor_type' => $definition['anchor'],
                    'display_name' => $definition['display_name'],
                ]
            );

            $role->syncPermissions($definition['permissions']);
        }
    }
}
