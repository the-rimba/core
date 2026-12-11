<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(LazilyRefreshDatabase::class);

test('users receive permissions through assigned roles', function () {
    $permission = Permission::create(['name' => 'view operations']);
    $role = Role::create(['name' => 'operator']);
    $role->givePermissionTo($permission);
    $user = User::factory()->create();

    expect($user->can('view operations'))->toBeFalse();

    $user->assignRole($role);

    expect($user->fresh()->can('view operations'))->toBeTrue();
});
