<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Rimba\Operation\Models\Asset;
use Rimba\Operation\Models\AssetModel;
use Rimba\Operation\Models\BomItem;
use Rimba\Operation\Models\Equipment;
use Rimba\Operation\Models\HierarchyScope;
use Rimba\Operation\Models\JobRole;
use Rimba\Operation\Models\Material;
use Rimba\Operation\Models\OperationsRole;
use Rimba\Operation\Models\Person;
use Rimba\Operation\Models\PersonQualification;
use Rimba\Operation\Models\Process;
use Rimba\Operation\Models\ProcessSegment;
use Rimba\Operation\Models\ProcessStep;
use Rimba\Operation\Models\Product;
use Rimba\Operation\Models\Specification;
use Rimba\Operation\Models\TaskAssignment;
use Rimba\Operation\Models\WorkInstruction;
use Rimba\Operation\Models\WorkInstructionScope;
use Rimba\Operation\Models\WorkOrder;
use Rimba\Qualification\Models\QualificationAttempt;
use Rimba\Qualification\Models\QualificationAttemptLog;
use Rimba\Qualification\Models\QualificationTest;
use Rimba\Qualification\Models\QualificationTestResult;
use RuntimeException;

class RimbaOperationsJsonSeeder extends Seeder
{
    /** @var array<class-string<Model>, array<int, int>> */
    private array $ids = [];

    public function run(): void
    {
        $this->ids = [];

        DB::transaction(function (): void {
            $roles = [];
            $personRoles = [];
            $instructionCategories = [];
            $steps = $this->rows('15_process_steps.json');

            foreach ($this->rows('18_task_assignments.json') as $assignment) {
                foreach ($steps as $step) {
                    if ($step['id'] === $assignment['process_step_id'] && $step['work_instruction_id'] !== null) {
                        $existingCategory = $instructionCategories[$step['work_instruction_id']] ?? $assignment['work_category'];
                        if ($existingCategory !== $assignment['work_category']) {
                            throw new RuntimeException("Cannot infer a unique category for instruction [{$step['work_instruction_id']}].");
                        }
                        $instructionCategories[$step['work_instruction_id']] = $assignment['work_category'];
                    }
                }
            }

            foreach ($this->rows('01_hierarchy_scopes.json') as $row) {
                $this->save(HierarchyScope::class, $row['id'], ['code' => $row['code']], [
                    ...Arr::only($row, ['name', 'level', 'timezone', 'is_active']),
                    'parent_id' => $this->id(HierarchyScope::class, $row['parent_id']),
                ]);
            }

            foreach ($this->rows('02_operations_roles.json') as $row) {
                $roles[$row['id']] = $row;
                $this->save(OperationsRole::class, $row['id'], ['name' => $row['name'], 'guard_name' => $row['guard_name']], [
                    'tier' => $row['tier'],
                    'domain' => $row['domain'],
                    'anchor_type' => $row['isa95_resource'],
                ]);
            }

            foreach ($this->rows('03_job_roles.json') as $row) {
                $role = $roles[$row['operations_role_id']] ?? throw new RuntimeException('Job role references an unknown operations role.');
                $personRoles[$row['id']] = match ($role['tier']) {
                    'operator' => 'operator',
                    'technician' => 'technician',
                    'engineer' => 'engineer',
                    'specialist' => $role['domain'] === 'quality' ? 'qa' : 'specialist',
                    'supervisor' => 'supervisor',
                    'executive', 'manager' => 'manager',
                    default => throw new RuntimeException("Cannot infer personnel role from tier [{$role['tier']}]."),
                };
                $this->save(JobRole::class, $row['id'], ['slug' => $row['code']], [
                    'name' => $row['title'],
                    'tier' => $role['tier'],
                    'domain' => $role['domain'],
                    'anchor_type' => $role['isa95_resource'],
                    'description' => $row['description'],
                    'operations_role_id' => $this->id(OperationsRole::class, $row['operations_role_id']),
                    'hierarchy_scope_id' => $this->id(HierarchyScope::class, $row['hierarchy_scope_id']),
                ]);
            }

            foreach ($this->rows('04_equipment.json') as $row) {
                if ($row['equipment_type'] !== 'work_unit') {
                    throw new RuntimeException("Unsupported equipment type [{$row['equipment_type']}].");
                }
                $this->save(Equipment::class, $row['id'], ['code' => $row['code']], [
                    'name' => $row['name'],
                    'type' => 'work_station',
                    'is_dispatchable' => $row['is_active'],
                    'status' => $row['is_active'] ? 'operational' : 'inactive',
                    'hierarchy_scope_id' => $this->id(HierarchyScope::class, $row['hierarchy_scope_id']),
                ]);
            }

            foreach ($this->rows('05_asset_models.json') as $row) {
                $this->save(AssetModel::class, $row['id'], ['code' => $row['code']], [
                    ...Arr::only($row, ['manufacturer', 'model_number', 'category', 'specs']),
                    'name' => $row['model_number'],
                ]);
            }

            foreach ($this->rows('06_assets.json') as $row) {
                $modelId = $this->id(AssetModel::class, $row['asset_model_id']);
                $this->save(Asset::class, $row['id'], ['asset_tag' => $row['asset_tag']], [
                    ...Arr::only($row, ['serial_number', 'status', 'commissioned_at']),
                    'asset_model_id' => $modelId,
                    'name' => AssetModel::findOrFail($modelId)->name.' ('.$row['asset_tag'].')',
                    'equipment_id' => $this->id(Equipment::class, $row['equipment_id']),
                    'hierarchy_scope_id' => $this->id(HierarchyScope::class, $row['hierarchy_scope_id']),
                    'next_calibration_at' => $row['next_calibration_due'],
                ]);
            }

            foreach ($this->rows('07_materials.json') as $row) {
                $this->save(Material::class, $row['id'], ['code' => $row['code']], Arr::only($row, ['name', 'uom', 'lot_tracked', 'shelf_life_days']));
            }

            foreach ($this->rows('08_products.json') as $row) {
                $this->save(Product::class, $row['id'], ['sku' => $row['code']], Arr::only($row, ['name', 'package_type', 'standard_batch_size', 'is_active']));
            }

            foreach ($this->rows('10_specifications.json') as $row) {
                $this->save(Specification::class, $row['id'], ['code' => $row['code']], [
                    'name' => $row['name'],
                    'parameters' => Arr::only($row, ['parameter', 'target_value', 'min_value', 'max_value', 'unit']),
                ]);
            }

            foreach ($this->rows('11_work_instructions.json') as $row) {
                $this->save(WorkInstruction::class, $row['id'], ['doc_number' => $row['code']], Arr::only($row, ['title', 'revision', 'status', 'effective_date', 'summary']));
            }

            foreach ($this->rows('12_work_instruction_scopes.json') as $row) {
                if ($row['scopable_type'] !== 'Equipment') {
                    throw new RuntimeException("Unsupported instruction scope [{$row['scopable_type']}].");
                }
                $category = $instructionCategories[$row['work_instruction_id']] ?? 'production';
                $this->save(WorkInstructionScope::class, $row['id'], [
                    'work_instruction_id' => $this->id(WorkInstruction::class, $row['work_instruction_id']),
                    'scopable_type' => (new Equipment)->getMorphClass(),
                    'scopable_id' => $this->id(Equipment::class, $row['scopable_id']),
                    'role_type' => $category === 'quality' ? 'qa' : 'operator',
                    'work_category' => $category,
                ], [
                    'is_mandatory' => $row['is_mandatory'],
                ]);
            }

            foreach ($this->rows('13_processes.json') as $row) {
                $this->save(Process::class, $row['id'], ['code' => $row['code']], [
                    ...Arr::only($row, ['name', 'version', 'is_active']),
                    'product_id' => $this->id(Product::class, $row['product_id']),
                    'work_category' => 'production',
                ]);
            }

            foreach ($this->rows('09_bom_items.json') as $row) {
                $processes = Process::query()
                    ->where('product_id', $this->id(Product::class, $row['product_id']))
                    ->get();
                if ($processes->isEmpty()) {
                    throw new RuntimeException("No process exists for BOM product [{$row['product_id']}].");
                }
                foreach ($processes as $process) {
                    $this->save(BomItem::class, $row['id'], [
                        'process_id' => $process->id,
                        'material_id' => $this->id(Material::class, $row['material_id']),
                    ], [
                        'quantity' => $row['quantity_per_unit'],
                        'uom' => $row['uom'],
                        'scrap_factor_pct' => $row['scrap_factor_pct'],
                    ]);
                }
            }

            foreach ($this->rows('14_process_segments.json') as $row) {
                $this->save(ProcessSegment::class, $row['id'], ['code' => $row['code']], [
                    'name' => $row['name'],
                    'hierarchy_scope_id' => $this->id(HierarchyScope::class, $row['hierarchy_scope_id']),
                    'standard_duration_seconds' => $row['standard_duration_mins'] * 60,
                ]);
            }

            foreach ($steps as $row) {
                $segment = ProcessSegment::findOrFail($this->id(ProcessSegment::class, $row['process_segment_id']));
                if (collect($steps)->where('process_segment_id', $row['process_segment_id'])->count() !== 1) {
                    throw new RuntimeException("Cannot infer step duration from shared segment [{$row['process_segment_id']}].");
                }
                $this->save(ProcessStep::class, $row['id'], [
                    'process_id' => $this->id(Process::class, $row['process_id']),
                    'sequence' => $row['sequence'],
                ], [
                    'name' => $row['name'],
                    'equipment_id' => $this->id(Equipment::class, $row['equipment_id']),
                    'process_segment_id' => $this->id(ProcessSegment::class, $row['process_segment_id']),
                    'work_instruction_id' => $this->id(WorkInstruction::class, $row['work_instruction_id']),
                    'standard_minutes' => $segment->standard_duration_seconds / 60,
                ]);
            }

            foreach ($this->rows('16_people.json') as $row) {
                $this->save(Person::class, $row['id'], ['employee_code' => $row['employee_code']], [
                    ...Arr::only($row, ['name', 'email', 'shift', 'is_active']),
                    'role_type' => $personRoles[$row['job_role_id']] ?? throw new RuntimeException('Person references an unknown job role.'),
                    'job_role_id' => $this->id(JobRole::class, $row['job_role_id']),
                    'hierarchy_scope_id' => $this->id(HierarchyScope::class, $row['hierarchy_scope_id']),
                ]);
            }

            foreach ($this->rows('17_work_orders.json') as $row) {
                $this->save(WorkOrder::class, $row['id'], ['order_number' => $row['order_number']], [
                    ...Arr::only($row, ['status', 'target_quantity', 'completed_quantity']),
                    'scheduled_start' => $this->timestamp($row['scheduled_start']),
                    'scheduled_end' => $this->timestamp($row['scheduled_end']),
                    'product_id' => $this->id(Product::class, $row['product_id']),
                    'process_id' => $this->id(Process::class, $row['process_id']),
                    'hierarchy_scope_id' => $this->id(HierarchyScope::class, $row['hierarchy_scope_id']),
                ]);
            }

            foreach ($this->rows('18_task_assignments.json') as $row) {
                $stepId = $this->id(ProcessStep::class, $row['process_step_id']);
                $step = ProcessStep::findOrFail($stepId);
                $taskNumber = 'JSON-'.str_pad((string) $row['id'], 8, '0', STR_PAD_LEFT);
                $workOrderId = $this->id(WorkOrder::class, $row['work_order_id']);
                $personId = $this->id(Person::class, $row['person_id']);
                $existing = TaskAssignment::where('task_number', $taskNumber)->first();
                if ($existing && ((int) $existing->work_order_id !== $workOrderId || (int) $existing->process_step_id !== $stepId || (int) $existing->person_id !== $personId)) {
                    throw new RuntimeException("Task number [{$taskNumber}] belongs to a different assignment.");
                }
                $this->save(TaskAssignment::class, $row['id'], ['task_number' => $taskNumber], [
                    'work_order_id' => $workOrderId,
                    'process_id' => $step->process_id,
                    'process_step_id' => $stepId,
                    'equipment_id' => $step->equipment_id,
                    'person_id' => $personId,
                    'asset_id' => $this->id(Asset::class, $row['asset_id']),
                    'work_category' => $row['work_category'],
                    'status' => $row['status'],
                    'assigned_at' => $this->timestamp($row['assigned_at']),
                ]);
            }

            foreach ($this->rows('19_qualification_tests.json') as $row) {
                $this->save(QualificationTest::class, $row['id'], ['code' => $row['code']], Arr::except($row, ['id', 'code']));
            }

            foreach ($this->rows('20_qualification_attempts.json') as $row) {
                $this->save(QualificationAttempt::class, $row['id'], ['attempt_code' => $row['attempt_code']], [
                    ...Arr::except($row, ['id', 'attempt_code', 'qualification_test_id', 'person_id', 'started_at', 'submitted_at']),
                    'qualification_test_id' => $this->id(QualificationTest::class, $row['qualification_test_id']),
                    'person_id' => $this->id(Person::class, $row['person_id']),
                    'started_at' => $this->timestamp($row['started_at']),
                    'submitted_at' => $this->timestamp($row['submitted_at']),
                ]);
            }

            foreach ($this->rows('21_qualification_attempt_logs.json') as $row) {
                $this->save(QualificationAttemptLog::class, $row['id'], [
                    'qualification_attempt_id' => $this->id(QualificationAttempt::class, $row['qualification_attempt_id']),
                    'event' => $row['event'],
                    'logged_at' => $this->timestamp($row['logged_at'])->format('Y-m-d H:i:s'),
                ], [
                    'person_id' => $this->id(Person::class, $row['person_id']),
                    'ip_address' => $row['ip_address'],
                    'context' => $row['context'],
                ]);
            }

            $certificates = $this->rows('22_qualification_test_results_and_person_qualifications.json');
            foreach ($certificates['qualification_test_results'] as $row) {
                $this->save(QualificationTestResult::class, $row['id'], ['certificate_code' => $row['certificate_code']], [
                    ...Arr::except($row, ['id', 'certificate_code', 'qualification_test_id', 'qualification_attempt_id', 'person_id', 'verified_by_id', 'qualified_at', 'expires_at']),
                    'qualification_test_id' => $this->id(QualificationTest::class, $row['qualification_test_id']),
                    'qualification_attempt_id' => $this->id(QualificationAttempt::class, $row['qualification_attempt_id']),
                    'person_id' => $this->id(Person::class, $row['person_id']),
                    'verified_by_id' => $this->id(Person::class, $row['verified_by_id']),
                    'qualified_at' => $this->timestamp($row['qualified_at']),
                    'expires_at' => $this->timestamp($row['expires_at']),
                ]);
            }

            foreach ($certificates['person_qualifications'] as $row) {
                $this->save(PersonQualification::class, $row['id'], [
                    'person_id' => $this->id(Person::class, $row['person_id']),
                    'qualifiable_type' => (new Equipment)->getMorphClass(),
                    'qualifiable_id' => $this->id(Equipment::class, $row['equipment_id']),
                    'qualification_code' => $row['qualification_code'],
                ], [
                    'certified_at' => $this->timestamp($row['certified_at']),
                    'valid_until' => Carbon::parse($row['expires_at'])->toDateString(),
                ]);
            }
        });
    }

    private function rows(string $file): array
    {
        return json_decode(File::get(database_path('seeders/data/'.$file)), true, flags: JSON_THROW_ON_ERROR);
    }

    private function timestamp(?string $value): ?Carbon
    {
        return $value === null ? null : Carbon::parse($value)->setTimezone(config('app.timezone'));
    }

    /** @param class-string<Model> $modelClass */
    private function save(string $modelClass, int $sourceId, array $identity, array $attributes): void
    {
        $model = $modelClass::updateOrCreate($identity, $attributes);
        $this->ids[$modelClass][$sourceId] = $model->getKey();
    }

    /** @param class-string<Model> $modelClass */
    private function id(string $modelClass, ?int $sourceId): ?int
    {
        if ($sourceId === null) {
            return null;
        }

        return $this->ids[$modelClass][$sourceId]
            ?? throw new RuntimeException("Missing seeded {$modelClass} reference [{$sourceId}].");
    }
}
