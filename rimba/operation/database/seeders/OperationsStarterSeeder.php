<?php

namespace Rimba\Operation\Database\Seeders;

use Illuminate\Database\Seeder;
use Rimba\Operation\Models\Asset;
use Rimba\Operation\Models\AssetModel;
use Rimba\Operation\Models\BomItem;
use Rimba\Operation\Models\Equipment;
use Rimba\Operation\Models\Material;
use Rimba\Operation\Models\Person;
use Rimba\Operation\Models\PersonQualification;
use Rimba\Operation\Models\Process;
use Rimba\Operation\Models\ProcessStep;
use Rimba\Operation\Models\Product;
use Rimba\Operation\Models\WorkInstruction;
use Rimba\Operation\Models\WorkInstructionScope;
use Rimba\Operation\Services\TaskDispatchService;

class OperationsStarterSeeder extends Seeder
{
    public function run(): void
    {
        $plant = Equipment::create(['code' => 'MY-NS-01', 'name' => 'Seremban Assembly Plant', 'type' => 'site']);
        $lineA = Equipment::create(['parent_id' => $plant->id, 'code' => 'LINE-A', 'name' => 'Servo Drive Line A', 'type' => 'line']);

        $station01 = Equipment::create([
            'parent_id' => $lineA->id,
            'code' => 'STN-01',
            'name' => 'Station 01 - Housing Prep',
            'type' => 'work_station',
            'is_dispatchable' => true,
        ]);

        $station02 = Equipment::create([
            'parent_id' => $lineA->id,
            'code' => 'STN-02',
            'name' => 'Station 02 - Final Torque',
            'type' => 'work_station',
            'is_dispatchable' => true,
        ]);

        $torqueModel = AssetModel::create([
            'code' => 'MOD-TRQ-500',
            'name' => 'Atlas Copco Digital Torque Wrench',
            'manufacturer' => 'Atlas Copco',
        ]);

        $wrench1 = Asset::create([
            'asset_model_id' => $torqueModel->id,
            'equipment_id' => $station01->id,
            'asset_tag' => 'AT-1001',
            'serial_number' => 'SN-AC-8801',
            'name' => 'Torque Wrench #1 (Station 01)',
            'status' => 'operational',
            'next_calibration_at' => now()->addMonths(6),
        ]);

        $wrench2 = Asset::create([
            'asset_model_id' => $torqueModel->id,
            'equipment_id' => $station02->id,
            'asset_tag' => 'AT-1002',
            'serial_number' => 'SN-AC-8802',
            'name' => 'Torque Wrench #2 (Station 02)',
            'status' => 'operational',
            'next_calibration_at' => now()->addMonths(6),
        ]);

        $product = Product::create(['sku' => 'SRV-DRV-900', 'name' => 'Industrial Servo Drive 900W', 'revision' => 'B']);
        $housing = Material::create(['code' => 'MAT-HSG-01', 'name' => 'Aluminum Motor Housing', 'uom' => 'pcs']);
        $bolts = Material::create(['code' => 'MAT-BLT-M6', 'name' => 'M6 Titanium Flange Bolt', 'uom' => 'pcs']);

        $prodProcess = Process::create([
            'product_id' => $product->id,
            'code' => 'PRC-PROD-900',
            'name' => 'Servo Drive 900W Assembly Routing',
            'work_category' => 'production',
        ]);

        ProcessStep::create([
            'process_id' => $prodProcess->id,
            'equipment_id' => $station01->id,
            'sequence' => 10,
            'name' => 'Install Housing & Bearings',
            'standard_minutes' => 12,
        ]);

        $step2 = ProcessStep::create([
            'process_id' => $prodProcess->id,
            'equipment_id' => $station02->id,
            'sequence' => 20,
            'name' => 'Torque Flange Bolts to 18Nm',
            'standard_minutes' => 8,
        ]);

        BomItem::create(['process_id' => $prodProcess->id, 'material_id' => $housing->id, 'quantity' => 1]);
        BomItem::create(['process_id' => $prodProcess->id, 'material_id' => $bolts->id, 'quantity' => 4]);

        $calProcess = Process::create([
            'code' => 'PRC-CAL-TRQ',
            'name' => 'Quarterly Torque Wrench Calibration',
            'work_category' => 'calibration',
        ]);

        $wiOperator = WorkInstruction::create([
            'doc_number' => 'WI-OP-STN02-01',
            'title' => 'Station 02 Flange Bolt Torquing Sequence',
            'revision' => '2.0',
            'summary' => 'Cross-pattern torquing sequence at 18Nm for Servo Drive 900W.',
        ]);

        WorkInstructionScope::create([
            'work_instruction_id' => $wiOperator->id,
            'role_type' => 'operator',
            'work_category' => 'production',
            'scopable_type' => $station02->getMorphClass(),
            'scopable_id' => $station02->id,
        ]);

        $wiTech = WorkInstruction::create([
            'doc_number' => 'WI-TECH-TRQ500',
            'title' => 'Atlas Copco MOD-TRQ-500 Calibration Procedure',
            'revision' => '1.4',
            'summary' => 'Verify 5-point torque accuracy on test bench and update calibration sticker.',
        ]);

        WorkInstructionScope::create([
            'work_instruction_id' => $wiTech->id,
            'role_type' => 'technician',
            'work_category' => 'calibration',
            'scopable_type' => $torqueModel->getMorphClass(),
            'scopable_id' => $torqueModel->id,
        ]);

        $operator = Person::create(['employee_code' => 'EMP-101', 'name' => 'Aisyah Rahman', 'role_type' => 'operator', 'shift' => 'Day']);
        $technician = Person::create(['employee_code' => 'EMP-205', 'name' => 'Daniel Lim', 'role_type' => 'technician', 'shift' => 'Day']);

        PersonQualification::create([
            'person_id' => $operator->id,
            'qualifiable_type' => $station02->getMorphClass(),
            'qualifiable_id' => $station02->id,
            'valid_until' => now()->addYear(),
        ]);

        PersonQualification::create([
            'person_id' => $technician->id,
            'qualifiable_type' => $torqueModel->getMorphClass(),
            'qualifiable_id' => $torqueModel->id,
            'valid_until' => now()->addYear(),
        ]);

        $dispatcher = app(TaskDispatchService::class);
        $dispatcher->dispatchOperatorStep($step2, $operator);
        $dispatcher->dispatchTechnicianAssetTask($wrench1, $technician, $calProcess->id);
        $dispatcher->dispatchTechnicianAssetTask($wrench2, $technician, $calProcess->id);
    }
}
