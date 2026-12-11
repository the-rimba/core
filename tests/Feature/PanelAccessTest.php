<?php

use App\Models\User;
use Database\Seeders\PanelRoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Rimba\Operation\Filament\Resources\PersonResource\Pages\CreatePerson;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    $this->seed(PanelRoleSeeder::class);
});

test('the lobby is public and the application opens there', function () {
    $this->get('/')->assertRedirect(route('filament.lobby.pages.dashboard'));
    $this->get('/lobby')->assertOk();
});

test('private panels redirect guests to their own login pages', function (string $panel) {
    $this->get('/'.$panel)->assertRedirect(route("filament.{$panel}.auth.login"));
})->with(['staff', 'team', 'admin']);

test('panel access requires the matching role', function (string $panel, string $role, bool $allowed) {
    $user = User::factory()->create();
    $user->assignRole($role);

    $response = $this->actingAs($user)->get('/'.$panel);

    if ($allowed) {
        $response->assertOk();
    } else {
        $response->assertForbidden();
    }
})->with([
    ['staff', 'staff', true],
    ['team', 'team', true],
    ['admin', 'admin', true],
    ['staff', 'team', false],
    ['team', 'staff', false],
    ['admin', 'staff', false],
    ['admin', 'team', false],
]);

test('an existing user can be granted a panel role', function () {
    $user = User::factory()->create();

    $this->artisan('app:grant-panel-access', ['email' => $user->email, 'role' => 'admin'])
        ->assertSuccessful();

    expect($user->fresh()->hasRole('admin'))->toBeTrue();
});

test('granting panel access rejects invalid roles and unknown users', function () {
    $user = User::factory()->create();

    $this->artisan('app:grant-panel-access', ['email' => $user->email, 'role' => 'owner'])
        ->assertExitCode(2);
    $this->artisan('app:grant-panel-access', ['email' => 'missing@example.com', 'role' => 'admin'])
        ->assertFailed();

    expect($user->fresh()->roles)->toHaveCount(0);
});

test('admin can open the installed package resources', function (string $path) {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $this->actingAs($admin)->get('/admin/'.$path)->assertOk();
})->with([
    'equipment',
    'equipment/create',
    'assets',
    'assets/create',
    'materials',
    'materials/create',
    'products',
    'products/create',
    'processes',
    'processes/create',
    'people',
    'people/create',
    'work-instructions',
    'work-instructions/create',
    'task-assignments',
    'qualification-tests',
    'qualification-tests/create',
    'qualification-attempts',
    'qualification-test-results',
    'assessment-runner',
]);

test('admin can link a user to a person through the workforce form', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs($admin);

    Livewire::test(CreatePerson::class)
        ->fillForm([
            'employee_code' => 'EMP-01',
            'name' => 'Operator',
            'user_id' => $admin->id,
            'role_type' => 'operator',
            'shift' => 'Day',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $this->assertDatabaseHas('people', ['employee_code' => 'EMP-01', 'user_id' => $admin->id]);
});
