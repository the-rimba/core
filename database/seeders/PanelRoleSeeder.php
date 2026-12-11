<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Rimba\Operation\Database\Seeders\OperationsPermissionSeeder;
use Rimba\Operation\Support\RolePermissionMatrix;
use Spatie\Permission\Models\Role;

class PanelRoleSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(OperationsPermissionSeeder::class);

        foreach (['staff', 'team', 'admin'] as $name) {
            $role = Role::findOrCreate($name, 'web');

            if ($name === 'admin') {
                $role->givePermissionTo(array_column(RolePermissionMatrix::allPermissions(), 'name'));
            }
        }
    }
}
