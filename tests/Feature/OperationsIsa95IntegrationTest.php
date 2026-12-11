<?php

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Rimba\Operation\Concerns\HasOperationsAuthorization;
use Rimba\Operation\Database\Seeders\OperationsJobRoleSeeder;
use Rimba\Operation\Database\Seeders\OperationsPermissionSeeder;
use Rimba\Operation\Enums\ActionVerb;
use Rimba\Operation\Enums\Isa95Resource;
use Rimba\Operation\Models\Equipment;
use Rimba\Operation\Models\HierarchyScope;
use Rimba\Operation\Models\JobRole;
use Rimba\Operation\Models\Material;
use Rimba\Operation\Models\Person;
use Rimba\Operation\Models\PersonQualification;
use Rimba\Operation\Models\ProcessSegment;
use Rimba\Operation\Models\WorkOrder;
use Rimba\Operation\OperationsCoreServiceProvider;
use Spatie\Permission\Models\Permission;

$loader = require __DIR__.'/../../vendor/autoload.php';
$operationDirectory = __DIR__.'/../../rimba/operation';
$manifest = json_decode(file_get_contents($operationDirectory.'/composer.json'), true, flags: JSON_THROW_ON_ERROR);
foreach ($manifest['autoload']['psr-4'] as $namespace => $path) {
    $loader->addPsr4($namespace, $operationDirectory.'/'.$path, true);
}

class OperationsTestUser extends User
{
    use HasOperationsAuthorization;

    protected $table = 'users';

    protected string $guard_name = 'web';
}

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    $this->app->register(OperationsCoreServiceProvider::class);
});

test('model policies check the permission for their own resource', function () {
    $user = User::factory()->create();
    $user->givePermissionTo(Permission::create(['name' => 'view.eq']));

    expect(Gate::forUser($user)->allows('viewAny', Equipment::class))->toBeTrue()
        ->and(Gate::forUser($user)->allows('viewAny', Material::class))->toBeFalse()
        ->and(Gate::forUser($user)->allows('create', Equipment::class))->toBeFalse();
});

test('operation requires an active qualification for the user and target', function () {
    $this->travelTo(now()->startOfDay());
    $user = OperationsTestUser::query()->findOrFail(User::factory()->create()->id);
    $other = User::factory()->create();
    $user->givePermissionTo(Permission::create(['name' => 'operate.eq']));
    $person = Person::create(['user_id' => $user->id, 'employee_code' => 'P1', 'name' => 'Operator', 'role_type' => 'operator']);
    $otherPerson = Person::create(['user_id' => $other->id, 'employee_code' => 'P2', 'name' => 'Other', 'role_type' => 'operator']);
    $equipment = Equipment::create(['code' => 'EQ1', 'name' => 'Station', 'type' => 'work_station']);
    $otherEquipment = Equipment::create(['code' => 'EQ2', 'name' => 'Other station', 'type' => 'work_station']);

    $qualification = PersonQualification::create([
        'person_id' => $otherPerson->id,
        'qualifiable_type' => $equipment->getMorphClass(),
        'qualifiable_id' => $equipment->id,
        'valid_until' => today()->addDay(),
    ]);

    expect(Gate::forUser($user)->allows('operate', $equipment))->toBeFalse();
    $qualification->update(['person_id' => $person->id, 'qualifiable_id' => $otherEquipment->id]);
    expect(Gate::forUser($user)->allows('operate', $equipment))->toBeFalse();
    $qualification->update(['qualifiable_id' => $equipment->id, 'valid_until' => today()->subDay()]);
    expect(Gate::forUser($user)->allows('operate', $equipment))->toBeFalse();
    $qualification->update(['valid_until' => today()]);
    expect(Gate::forUser($user)->allows('operate', $equipment))->toBeTrue()
        ->and($person->isQualifiedFor($equipment))->toBeTrue()
        ->and($user->activeQualifications()->count())->toBe(1)
        ->and($user->canPerformOperation(ActionVerb::Operate, Isa95Resource::Equipment, $equipment))->toBeTrue()
        ->and($user->canPerformOperation(ActionVerb::Operate, Isa95Resource::Equipment))->toBeFalse();
});

test('work orders can reference integer keyed operations records', function () {
    $scope = HierarchyScope::create(['code' => 'SITE', 'name' => 'Site', 'level' => 'site']);
    $equipment = Equipment::create(['code' => 'EQ1', 'name' => 'Station', 'type' => 'work_station', 'hierarchy_scope_id' => $scope->id]);
    $segment = ProcessSegment::create(['code' => 'STEP', 'name' => 'Step', 'hierarchy_scope_id' => $scope->id]);

    $order = WorkOrder::create([
        'order_number' => 'WO1',
        'hierarchy_scope_id' => $scope->id,
        'equipment_id' => $equipment->id,
        'process_segment_id' => $segment->id,
    ]);

    expect($order->equipment->is($equipment))->toBeTrue()
        ->and($order->processSegment->is($segment))->toBeTrue()
        ->and($scope->workOrders()->count())->toBe(1);
});

test('ISA-95 roles and permissions can be seeded repeatedly', function () {
    $this->seed(OperationsPermissionSeeder::class);
    $this->seed(OperationsJobRoleSeeder::class);
    $this->seed(OperationsPermissionSeeder::class);
    $this->seed(OperationsJobRoleSeeder::class);

    expect(JobRole::where('slug', 'production-machine-operator')->count())->toBe(1);
});
