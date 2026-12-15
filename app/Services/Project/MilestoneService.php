<?php

namespace App\Services\Project;

use App\Models\Project\Milestone;
use App\Models\Project\Project;
use App\Models\Project\ProjectAudit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class MilestoneService
{
    private const BASELINE_FIELDS = [
        'weight',
        'start_date',
        'due_date',
    ];

    private const EDITABLE_FIELDS = [
        'name',
        'description',
        'weight',
        'start_date',
        'due_date',
    ];

    /**
     * Create a milestone.
     * New milestones are only allowed while project is draft.
     */
    public function create(
        int $projectId,
        array $data,
        int $actorId
    ): Milestone {
        return DB::transaction(function () use (
            $projectId,
            $data,
            $actorId
        ) {
            $project = $this->lockProject($projectId);

            $this->validateActor($actorId);
            $this->validateProjectMutable($project);

            if ($project->status !== 'draft') {
                throw ValidationException::withMessages([
                    'project' => 'Milestones can only be created while the project is in draft status.',
                ]);
            }

            $validated = $this->validateMilestoneData($data);

            $this->validateMilestoneDates($project, $validated);

            $this->validateDraftWeight(
                $project->id,
                $this->decimalToHundredths($validated['weight'])
            );

            $milestone = Milestone::create([
                'project_id' => $project->id,
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'weight' => $validated['weight'],
                'start_date' => $validated['start_date'],
                'due_date' => $validated['due_date'],
                'status' => 'planned',
                'completed_at' => null,
            ]);

            $this->writeAudit(
                $project,
                $actorId,
                $milestone,
                'milestone.created',
                null,
                $this->auditValues($milestone)
            );

            return $milestone->fresh(['project']);
        });
    }

    /**
     * Update milestone information and baseline fields.
     */
    public function update(
        int $milestoneId,
        array $data,
        int $actorId
    ): Milestone {
        return DB::transaction(function () use (
            $milestoneId,
            $data,
            $actorId
        ) {
            $reference = Milestone::query()
                ->findOrFail($milestoneId);

            $project = $this->lockProject(
                (int) $reference->project_id
            );

            $milestone = Milestone::query()
                ->lockForUpdate()
                ->findOrFail($milestoneId);

            $this->validateActor($actorId);
            $this->validateProjectMutable($project);

            if (in_array(
                $project->status,
                ['in_progress', 'on_hold'],
                true
            )) {
                $attemptedBaselineChange = array_intersect(
                    array_keys($data),
                    self::BASELINE_FIELDS
                );

                if (! empty($attemptedBaselineChange)) {
                    throw ValidationException::withMessages([
                        'baseline' => 'Milestone baseline is locked after project execution starts.',
                    ]);
                }
            }

            $unknownFields = array_diff(
                array_keys($data),
                self::EDITABLE_FIELDS
            );

            if (! empty($unknownFields)) {
                throw ValidationException::withMessages([
                    'milestone' => 'Unsupported milestone fields: '
                        . implode(', ', $unknownFields),
                ]);
            }

            $currentData = [
                'name' => $milestone->name,
                'description' => $milestone->description,
                'weight' => (string) $milestone->weight,
                'start_date' => $milestone->start_date->toDateString(),
                'due_date' => $milestone->due_date->toDateString(),
            ];

            $mergedData = array_merge($currentData, $data);

            $validated = $this->validateMilestoneData(
                $mergedData
            );

            $this->validateMilestoneDates(
                $project,
                $validated
            );

            if (in_array(
                $project->status,
                ['draft', 'planned'],
                true
            )) {
                $newWeight = $this->decimalToHundredths(
                    $validated['weight']
                );

                $this->validateWeightTotalAfterUpdate(
                    $project,
                    $milestone,
                    $newWeight
                );
            }

            $oldValues = $this->auditValues($milestone);

            $milestone->fill($validated);

            if ($milestone->isDirty()) {
                $milestone->save();

                $this->writeAudit(
                    $project,
                    $actorId,
                    $milestone,
                    'milestone.updated',
                    $oldValues,
                    $this->auditValues($milestone)
                );
            }

            return $milestone->fresh(['project']);
        });
    }

    /**
     * Change milestone status.
     */
    public function transitionStatus(
        int $milestoneId,
        string $targetStatus,
        int $actorId
    ): Milestone {
        return DB::transaction(function () use (
            $milestoneId,
            $targetStatus,
            $actorId
        ) {
            $reference = Milestone::query()
                ->findOrFail($milestoneId);

            $project = $this->lockProject(
                (int) $reference->project_id
            );

            $milestone = Milestone::query()
                ->lockForUpdate()
                ->findOrFail($milestoneId);

            $this->validateActor($actorId);
            $this->validateProjectMutable($project);

            if ($project->status !== 'in_progress') {
                throw ValidationException::withMessages([
                    'project' => 'Milestone status can only change while the project is in progress.',
                ]);
            }

            $allowedTransitions = [
                'planned' => [
                    'in_progress',
                    'completed',
                    'cancelled',
                ],
                'in_progress' => [
                    'completed',
                    'cancelled',
                ],
                'completed' => [],
                'cancelled' => [],
            ];

            $currentStatus = $milestone->status;

            if (! in_array(
                $targetStatus,
                $allowedTransitions[$currentStatus] ?? [],
                true
            )) {
                throw ValidationException::withMessages([
                    'status' => "Milestone transition from {$currentStatus} to {$targetStatus} is not allowed.",
                ]);
            }

            $oldValues = [
                'status' => $currentStatus,
                'completed_at' => $milestone->completed_at?->toDateTimeString(),
            ];

            $milestone->status = $targetStatus;

            if ($targetStatus === 'completed') {
                $milestone->completed_at = now();
            } else {
                $milestone->completed_at = null;
            }

            $milestone->save();

            $this->writeAudit(
                $project,
                $actorId,
                $milestone,
                'milestone.status_changed',
                $oldValues,
                [
                    'status' => $milestone->status,
                    'completed_at' => $milestone->completed_at?->toDateTimeString(),
                ]
            );

            return $milestone->fresh(['project']);
        });
    }

    /**
     * Delete milestone.
     * Only draft projects allow milestone deletion.
     */
    public function delete(
        int $milestoneId,
        int $actorId
    ): void {
        DB::transaction(function () use (
            $milestoneId,
            $actorId
        ) {
            $reference = Milestone::query()
                ->findOrFail($milestoneId);

            $project = $this->lockProject(
                (int) $reference->project_id
            );

            $milestone = Milestone::query()
                ->lockForUpdate()
                ->findOrFail($milestoneId);

            $this->validateActor($actorId);
            $this->validateProjectMutable($project);

            if ($project->status !== 'draft') {
                throw ValidationException::withMessages([
                    'project' => 'Milestones can only be deleted while the project is in draft status.',
                ]);
            }

            $this->writeAudit(
                $project,
                $actorId,
                $milestone,
                'milestone.deleted',
                $this->auditValues($milestone),
                null
            );

            $milestone->delete();
        });
    }

    /**
     * Calculate weighted project progress.
     * Cancelled milestones are excluded from the denominator.
     */
    public function calculateProgress(int $projectId): array
    {
        $project = Project::query()
            ->findOrFail($projectId);

        $milestones = Milestone::query()
            ->where('project_id', $project->id)
            ->get(['weight', 'status']);

        $totalWeight = 0;
        $completedWeight = 0;

        foreach ($milestones as $milestone) {
            if ($milestone->status === 'cancelled') {
                continue;
            }

            $weight = $this->decimalToHundredths(
                $milestone->weight
            );

            $totalWeight += $weight;

            if ($milestone->status === 'completed') {
                $completedWeight += $weight;
            }
        }

        $progress = $totalWeight > 0
            ? round(($completedWeight / $totalWeight) * 100, 2)
            : 0.00;

        return [
            'project_id' => $project->id,
            'total_weight' => number_format($totalWeight / 100, 2, '.', ''),
            'completed_weight' => number_format($completedWeight / 100, 2, '.', ''),
            'progress' => $progress,
        ];
    }

    /**
     * Lock project first to serialize all milestone operations.
     */
    private function lockProject(int $projectId): Project
    {
        return Project::query()
            ->lockForUpdate()
            ->findOrFail($projectId);
    }

    /**
     * Validate actor.
     */
    private function validateActor(int $actorId): void
    {
        $active = DB::table('users')
            ->where('id', $actorId)
            ->where('is_active', true)
            ->exists();

        if (! $active) {
            throw ValidationException::withMessages([
                'actor' => 'Authenticated user is invalid or inactive.',
            ]);
        }
    }

    /**
     * Prevent changes to terminal projects.
     */
    private function validateProjectMutable(Project $project): void
    {
        if (in_array(
            $project->status,
            ['completed', 'cancelled'],
            true
        )) {
            throw ValidationException::withMessages([
                'project' => 'Completed or cancelled projects cannot be modified.',
            ]);
        }
    }

    /**
     * Validate milestone data.
     */
    private function validateMilestoneData(array $data): array
    {
        return Validator::make($data, [
            'name' => [
                'required',
                'string',
                'max:150',
            ],
            'description' => [
                'nullable',
                'string',
            ],
            'weight' => [
                'required',
                'numeric',
                'gt:0',
                'lte:100',
                'regex:/^\d+(?:\.\d{1,2})?$/',
            ],
            'start_date' => [
                'required',
                'date_format:Y-m-d',
            ],
            'due_date' => [
                'required',
                'date_format:Y-m-d',
                'after_or_equal:start_date',
            ],
        ])->validate();
    }

    /**
     * Validate milestone dates against project schedule.
     */
    private function validateMilestoneDates(
        Project $project,
        array $data
    ): void {
        $projectStart = $project->start_date->toDateString();
        $projectEnd = $project->end_date->toDateString();

        if (
            $data['start_date'] < $projectStart
            || $data['due_date'] > $projectEnd
        ) {
            throw ValidationException::withMessages([
                'dates' => 'Milestone dates must be within the project schedule.',
            ]);
        }
    }

    /**
     * Draft milestone weights may be built incrementally,
     * but cannot exceed 100%.
     */
    private function validateDraftWeight(
        int $projectId,
        int $newWeight
    ): void {
        $currentWeight = DB::table('milestones')
            ->where('project_id', $projectId)
            ->sum('weight');

        $total = $this->decimalToHundredths($currentWeight)
            + $newWeight;

        if ($total > 10000) {
            throw ValidationException::withMessages([
                'weight' => 'Total draft milestone weight cannot exceed 100.00%.',
            ]);
        }
    }

    /**
     * Validate total weight after updating an existing milestone.
     */
    private function validateWeightTotalAfterUpdate(
        Project $project,
        Milestone $milestone,
        int $newWeight
    ): void {
        $otherWeight = DB::table('milestones')
            ->where('project_id', $project->id)
            ->where('id', '!=', $milestone->id)
            ->sum('weight');

        $total = $this->decimalToHundredths($otherWeight)
            + $newWeight;

        if ($project->status === 'draft' && $total > 10000) {
            throw ValidationException::withMessages([
                'weight' => 'Total draft milestone weight cannot exceed 100.00%.',
            ]);
        }

        if ($project->status === 'planned' && $total !== 10000) {
            throw ValidationException::withMessages([
                'weight' => 'Total milestone weight must remain exactly 100.00% after baseline finalization.',
            ]);
        }
    }

    /**
     * Convert DECIMAL(5,2) to integer hundredths.
     */
    private function decimalToHundredths(mixed $value): int
    {
        $value = (string) $value;

        if (! preg_match('/^\d+(?:\.\d{1,2})?$/', $value)) {
            throw new \UnexpectedValueException(
                'Invalid decimal value for milestone weight.'
            );
        }

        [$whole, $fraction] = array_pad(
            explode('.', $value, 2),
            2,
            ''
        );

        $fraction = str_pad($fraction, 2, '0');

        return ((int) $whole * 100) + (int) $fraction;
    }

    /**
     * Get milestone fields for audit.
     */
    private function auditValues(Milestone $milestone): array
    {
        return [
            'name' => $milestone->name,
            'description' => $milestone->description,
            'weight' => (string) $milestone->weight,
            'start_date' => $milestone->start_date->toDateString(),
            'due_date' => $milestone->due_date->toDateString(),
            'status' => $milestone->status,
            'completed_at' => $milestone->completed_at?->toDateTimeString(),
        ];
    }

    /**
     * Write immutable audit record.
     */
    private function writeAudit(
        Project $project,
        int $actorId,
        Milestone $milestone,
        string $action,
        ?array $oldValues,
        ?array $newValues
    ): ProjectAudit {
        return ProjectAudit::create([
            'project_id' => $project->id,
            'user_id' => $actorId,
            'action' => $action,
            'entity_type' => Milestone::class,
            'entity_id' => $milestone->id,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'metadata' => [
                'source' => 'milestone_service',
            ],
        ]);
    }
}
