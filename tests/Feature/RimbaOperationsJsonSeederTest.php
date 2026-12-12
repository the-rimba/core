<?php

use Database\Seeders\RimbaOperationsJsonSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Rimba\Operation\Models\Asset;
use Rimba\Operation\Models\AssetModel;
use Rimba\Operation\Models\Equipment;
use Rimba\Operation\Models\HierarchyScope;
use Rimba\Operation\Models\JobRole;
use Rimba\Operation\Models\Material;
use Rimba\Operation\Models\Person;
use Rimba\Operation\Models\PersonQualification;
use Rimba\Operation\Models\Process;
use Rimba\Operation\Models\ProcessStep;
use Rimba\Operation\Models\Product;
use Rimba\Operation\Models\TaskAssignment;
use Rimba\Operation\Models\WorkInstruction;
use Rimba\Qualification\Models\QualificationAttempt;
use Rimba\Qualification\Models\QualificationTest;
use Spatie\Permission\Models\Role;

uses(LazilyRefreshDatabase::class);

test('JSON seed records preserve their relationships and are safe to import repeatedly', function () {
    config()->set('app.timezone', 'UTC');
    Role::create(['name' => 'existing', 'guard_name' => 'web']);
    Equipment::create(['code' => 'EXISTING', 'name' => 'Existing station', 'type' => 'work_station']);
    Person::create(['employee_code' => 'EXISTING', 'name' => 'Existing person', 'role_type' => 'operator']);
    HierarchyScope::create(['code' => 'EXISTING', 'name' => 'Existing scope', 'level' => 'site']);
    AssetModel::create(['code' => 'EXISTING', 'name' => 'Existing model']);
    Material::create(['code' => 'EXISTING', 'name' => 'Existing material', 'uom' => 'pcs']);
    $existingProduct = Product::create(['sku' => 'EXISTING', 'name' => 'Existing product']);
    Process::create(['product_id' => $existingProduct->id, 'code' => 'EXISTING', 'name' => 'Existing process', 'work_category' => 'production']);
    $seedProduct = Product::create(['sku' => 'PRD-MCU-QFN64', 'name' => 'Existing seeded product']);
    $otherProcess = Process::create(['product_id' => $seedProduct->id, 'code' => 'OTHER-FLOW', 'name' => 'Other flow', 'work_category' => 'production']);
    WorkInstruction::create(['doc_number' => 'EXISTING', 'title' => 'Existing instruction']);
    QualificationTest::create(['code' => 'EXISTING', 'title' => 'Existing test']);

    $this->seed(RimbaOperationsJsonSeeder::class);
    $this->seed(RimbaOperationsJsonSeeder::class);

    $equipment = Equipment::where('code', 'EQ-WB-01')->firstOrFail();
    $person = Person::where('employee_code', 'EMP-1001')->firstOrFail();
    $product = Product::where('sku', 'PRD-MCU-QFN64')->firstOrFail();
    $process = Process::where('code', 'PRC-QFN-ASSY-V3')->firstOrFail();
    $instruction = WorkInstruction::where('doc_number', 'SOP-WB-204')->firstOrFail();
    $attempt = QualificationAttempt::where('attempt_code', 'ATT-WB204-001')->firstOrFail();
    $asset = Asset::where('asset_tag', 'AST-BK-00103')->firstOrFail();
    $jobRole = JobRole::where('slug', 'JR-OP-WB')->firstOrFail();
    $scheduledTask = TaskAssignment::where('task_number', 'JSON-00000002')->firstOrFail();

    expect($equipment->id)->not->toBe(3)
        ->and($attempt->person_id)->toBe($person->id)
        ->and($process->product_id)->toBe($product->id)
        ->and($process->bomItems()->count())->toBe(5)
        ->and($otherProcess->bomItems()->count())->toBe(5)
        ->and($instruction->scopes()->count())->toBe(2)
        ->and($asset->next_calibration_at->toDateString())->toBe('2027-01-20')
        ->and($attempt->started_at->format('Y-m-d H:i:s'))->toBe('2026-06-15 01:00:00')
        ->and($jobRole->tier->value)->toBe('operator')
        ->and($person->role_type)->toBe('operator')
        ->and(ProcessStep::where('name', '64-Pin Cu Wire Bonding')->firstOrFail()->standard_minutes)->toBe(90)
        ->and($scheduledTask->assigned_at->format('Y-m-d H:i:s'))->toBe('2026-12-11 06:00:00')
        ->and($scheduledTask->dispatched_at)->toBeNull()
        ->and(AssetModel::where('code', 'AM-KS-ICONN')->firstOrFail()->specs['ultrasonic_freq_khz'])->toBe(120);

    $this->assertDatabaseHas('assets', [
        'asset_tag' => 'AST-BK-00103',
        'equipment_id' => $equipment->id,
    ]);
    $this->assertDatabaseHas('person_qualifications', [
        'person_id' => $person->id,
        'qualifiable_type' => $equipment->getMorphClass(),
        'qualifiable_id' => $equipment->id,
        'qualification_code' => 'OQ-WB-204',
    ]);
    expect(PersonQualification::where('person_id', $person->id)->firstOrFail()->valid_until->toDateString())->toBe('2027-06-15');
    $this->assertDatabaseHas('work_orders', ['order_number' => 'WO-2026-0881', 'product_id' => $product->id, 'target_quantity' => 5000]);
    $this->assertDatabaseHas('job_roles', ['slug' => 'JR-OP-WB', 'operations_role_id' => Role::where('name', 'certified_bonder_operator')->value('id')]);
    $this->assertDatabaseHas('work_instruction_scopes', ['work_instruction_id' => $instruction->id, 'scopable_id' => $equipment->id, 'role_type' => 'operator', 'is_mandatory' => true]);
    $this->assertDatabaseHas('materials', ['code' => 'MAT-WFR-300CMOS', 'lot_tracked' => true, 'shelf_life_days' => 365]);
    $this->assertDatabaseCount('bom_items', 12);
    $this->assertDatabaseCount('task_assignments', 3);
    $this->assertDatabaseCount('oq_qualification_attempt_logs', 6);
    $this->assertDatabaseCount('oq_qualification_test_results', 4);
});

test('a conflicting record rolls back the entire JSON import', function () {
    $model = AssetModel::create(['code' => 'EXISTING', 'name' => 'Existing model']);
    $existing = Asset::create([
        'asset_model_id' => $model->id,
        'asset_tag' => 'EXISTING',
        'name' => 'Existing asset',
        'serial_number' => 'DSC-6362-8841',
    ]);

    expect(fn () => $this->seed(RimbaOperationsJsonSeeder::class))->toThrow(QueryException::class);

    $this->assertDatabaseCount('hierarchy_scopes', 0);
    $this->assertModelExists($existing);
    $this->assertDatabaseCount('assets', 1);
});

test('the additional columns can be migrated onto existing operations data', function () {
    $migration = require base_path('rimba/operation/database/migrations/2026_12_11_143820_add_json_seed_fields_to_operations_tables.php');
    $migration->down();
    $person = Person::create(['employee_code' => 'EXISTING', 'name' => 'Existing person', 'role_type' => 'operator']);
    $product = Product::create(['sku' => 'EXISTING', 'name' => 'Existing product']);

    $migration->up();

    $this->assertDatabaseHas('people', ['id' => $person->id, 'name' => 'Existing person', 'is_active' => true]);
    $this->assertDatabaseHas('products', ['id' => $product->id, 'name' => 'Existing product', 'is_active' => true]);
});
