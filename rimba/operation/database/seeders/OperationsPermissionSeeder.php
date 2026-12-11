<?php

namespace Rimba\Operation\Database\Seeders;

use Illuminate\Database\Seeder;
use Rimba\Operation\Support\RolePermissionMatrix;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class OperationsPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $guard = config('operations-core.guard_name', 'web');

        foreach (RolePermissionMatrix::allPermissions() as $item) {
            Permission::updateOrCreate(
                [
                    'name' => $item['name'],
                    'guard_name' => $guard,
                ],
                [
                    'verb' => $item['verb'],
                    'resource' => $item['resource'],
                ]
            );
        }
    }
}
