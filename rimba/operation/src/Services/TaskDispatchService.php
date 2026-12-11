<?php

namespace Rimba\Operation\Services;

use DomainException;
use Illuminate\Support\Str;
use Rimba\Operation\Models\Asset;
use Rimba\Operation\Models\Equipment;
use Rimba\Operation\Models\Person;
use Rimba\Operation\Models\ProcessStep;
use Rimba\Operation\Models\TaskAssignment;
use Rimba\Operation\Models\WorkInstructionScope;

class TaskDispatchService
{
    public function dispatchOperatorStep(ProcessStep $step, Person $operator): TaskAssignment
    {
        $station = $step->equipment;

        if (! $station instanceof Equipment) {
            throw new DomainException('Process step has no assigned station.');
        }

        foreach ($station->assets as $asset) {
            if (! $asset->isReady()) {
                $status = is_object($asset->status) ? $asset->status->value : $asset->status;
                throw new DomainException("Asset [{$asset->asset_tag}] at {$station->name} is not ready ({$status}).");
            }
        }

        if (! $operator->isQualifiedFor($station)) {
            throw new DomainException("Operator [{$operator->name}] is not qualified for {$station->name}.");
        }

        $instructions = WorkInstructionScope::with('workInstruction')
            ->where('role_type', 'operator')
            ->where('scopable_type', $station->getMorphClass())
            ->where('scopable_id', $station->id)
            ->get()
            ->pluck('workInstruction.doc_number')
            ->values()
            ->all();

        return TaskAssignment::create([
            'task_number' => 'TSK-'.strtoupper(Str::random(6)),
            'process_id' => $step->process_id,
            'process_step_id' => $step->id,
            'equipment_id' => $station->id,
            'person_id' => $operator->id,
            'status' => 'dispatched',
            'dispatched_at' => now(),
            'dispatch_payload' => [
                'type' => 'operator_execution',
                'station' => $station->code,
                'step' => $step->name,
                'work_instructions' => $instructions,
            ],
        ]);
    }

    public function dispatchTechnicianAssetTask(Asset $asset, Person $technician, int $processId): TaskAssignment
    {
        if (! $technician->isQualifiedFor($asset->model)) {
            throw new DomainException("Technician [{$technician->name}] is not certified for {$asset->model->name}.");
        }

        $instructions = WorkInstructionScope::with('workInstruction')
            ->where('role_type', 'technician')
            ->where('scopable_type', $asset->model->getMorphClass())
            ->where('scopable_id', $asset->asset_model_id)
            ->get()
            ->pluck('workInstruction.doc_number')
            ->values()
            ->all();

        return TaskAssignment::create([
            'task_number' => 'MNT-'.strtoupper(Str::random(6)),
            'process_id' => $processId,
            'equipment_id' => $asset->equipment_id,
            'asset_id' => $asset->id,
            'person_id' => $technician->id,
            'status' => 'dispatched',
            'dispatched_at' => now(),
            'dispatch_payload' => [
                'type' => 'technician_maintenance',
                'asset_tag' => $asset->asset_tag,
                'location_station' => $asset->equipment?->code,
                'shared_work_instructions' => $instructions,
            ],
        ]);
    }
}
