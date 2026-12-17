<?php

namespace App\Services\Project;

use App\Models\Organization\Employee;
use App\Models\Project\Project;
use App\Models\Project\ProjectAudit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Carbon;

class ProjectService
{
    /**
     * Fields that can be managed through this service.
     */
    private const PROJECT_FIELDS = [
        'project_code',
        'name',
        'description',
        'objectives',
        'scope',
        'project_manager_id',
        'start_date',
        'end_date',
        'actual_end_date',
        'priority',
    ];

    /**
     * Create a new project.
     */
    public function create(array $data, int $actorId): Project
    {
        return DB::transaction(function () use ($data, $actorId) {
            $this->validateActor($actorId);

            $validated = $this->validateProjectData($data);

            $this->validateActiveProjectManager(
                (int) $validated['project_manager_id']
            );

            $project = Project::create([
                ...$validated,
                'status' => 'draft',
                'created_by' => $actorId,
            ]);

            $this->writeAudit(
                project: $project,
                actorId: $actorId,
                action: 'project.created',
                oldValues: null,
                newValues: $this->auditValues($project, self::PROJECT_FIELDS),
                metadata: [
                    'source' => 'project_service',
                ]
            );

            return $project->fresh([
                'projectManager',
                'creator',
            ]);
        });
    }

    /**
     * Update an existing project.
     */
    public function update(
        int $projectId,
        array $data,
        int $actorId
    ): Project {
        return DB::transaction(function () use (
            $projectId,
            $data,
            $actorId
        ) {
            $this->validateActor($actorId);

            $project = Project::query()
                ->lockForUpdate()
                ->findOrFail($projectId);

            $currentData = $this->auditValues(
                $project,
                self::PROJECT_FIELDS
            );

            $mergedData = array_merge(
                $currentData,
                array_intersect_key(
                    $data,
                    array_flip(self::PROJECT_FIELDS)
                )
            );

            $validated = $this->validateProjectData(
                $mergedData,
                $project->id
            );

            $this->validateActiveProjectManager(
                (int) $validated['project_manager_id']
            );

            $project->fill($validated);

            $dirtyFields = array_keys($project->getDirty());

            if (! empty($dirtyFields)) {
                $oldValues = [];
                $newValues = [];

                foreach ($dirtyFields as $field) {
                    $oldValues[$field] = $currentData[$field] ?? null;

                    $newValues[$field] = $project->getAttributes()[$field];
                }

                $project->save();

                $this->writeAudit(
                    project: $project,
                    actorId: $actorId,
                    action: 'project.updated',
                    oldValues: $oldValues,
                    newValues: $newValues,
                    metadata: [
                        'source' => 'project_service',
                        'changed_fields' => $dirtyFields,
                    ]
                );
            }

            return $project->fresh([
                'projectManager',
                'creator',
            ]);
        });
    }

    /**
 * Change project lifecycle status.
 */
public function transitionStatus(
    int $projectId,
    string $targetStatus,
    int $actorId
): Project {
    return DB::transaction(function () use (
        $projectId,
        $targetStatus,
        $actorId
    ) {
        $this->validateActor($actorId);

        $project = Project::query()
            ->lockForUpdate()
            ->findOrFail($projectId);

        $allowedTransitions = [
            'draft' => [
                'planned',
            ],
            'planned' => [
                'in_progress',
                'on_hold',
                'cancelled',
            ],
            'in_progress' => [
                'on_hold',
                'completed',
                'cancelled',
            ],
            'on_hold' => [
                'planned',
                'in_progress',
                'cancelled',
            ],
            'completed' => [],
            'cancelled' => [],
        ];

        $currentStatus = $project->status;

        if (! in_array(
            $targetStatus,
            $allowedTransitions[$currentStatus] ?? [],
            true
        )) {
            throw ValidationException::withMessages([
                'status' => "Transition from {$currentStatus} to {$targetStatus} is not allowed.",
            ]);
        }

        // Project Manager must remain active.
        $this->validateActiveProjectManager(
            (int) $project->project_manager_id
        );

        // Finalize project planning baseline.
        if (
            $currentStatus === 'draft'
            && $targetStatus === 'planned'
        ) {
            $this->validateMilestoneBaseline($project);
        }

        // Validate project completion.
        if ($targetStatus === 'completed') {

            // All active milestones must be completed.
            // Cancelled milestones are excluded.
            $this->validateMilestoneCompletion($project);

            $completionDate = Carbon::today()->toDateString();

            if ($completionDate < $project->start_date->toDateString()) {
                throw ValidationException::withMessages([
                    'actual_end_date' => 'Project cannot be completed before its start date.',
                ]);
            }

            $project->actual_end_date = $completionDate;
        }

        $oldValues = [
            'status' => $project->status,
            'actual_end_date' => $project->actual_end_date?->toDateString(),
        ];

        $project->status = $targetStatus;

        if ($targetStatus === 'completed') {
            $project->actual_end_date = Carbon::today()->toDateString();
        }

        $project->save();

        $newValues = [
            'status' => $project->status,
            'actual_end_date' => $project->actual_end_date?->toDateString(),
        ];

        $this->writeAudit(
            project: $project,
            actorId: $actorId,
            action: 'project.status_changed',
            oldValues: $oldValues,
            newValues: $newValues,
            metadata: [
                'source' => 'project_service',
                'from_status' => $currentStatus,
                'to_status' => $targetStatus,
            ]
        );

        return $project->fresh([
            'projectManager',
            'creator',
            'milestones',
        ]);
    });
}

/**
 * Validate milestone baseline before project planning.
 *
 * Requirements:
 * - At least one milestone.
 * - Total milestone weight must equal 100.00.
 * - Milestone dates must be inside project dates.
 */
private function validateMilestoneBaseline(Project $project): void
{
    $milestones = DB::table('milestones')
        ->where('project_id', $project->id)
        ->orderBy('id')
        ->lockForUpdate()
        ->get([
            'id',
            'weight',
            'start_date',
            'due_date',
        ]);

    if ($milestones->isEmpty()) {
        throw ValidationException::withMessages([
            'milestones' => 'Project must have at least one milestone before being planned.',
        ]);
    }

    $totalWeight = DB::table('milestones')
        ->where('project_id', $project->id)
        ->sum('weight');

    if ($this->decimalToHundredths($totalWeight) !== 10000) {
        throw ValidationException::withMessages([
            'milestones' => 'Total milestone weight must be exactly 100.00%.',
        ]);
    }

    foreach ($milestones as $milestone) {
        if (
            $milestone->start_date < $project->start_date->toDateString()
            || $milestone->due_date > $project->end_date->toDateString()
        ) {
            throw ValidationException::withMessages([
                'milestones' => "Milestone ID {$milestone->id} has dates outside the project schedule.",
            ]);
        }
    }
}

/**
 * Validate milestone completion before completing project.
 *
 * Cancelled milestones are excluded.
 * At least one non-cancelled milestone must exist.
 * All non-cancelled milestones must be completed.
 */
private function validateMilestoneCompletion(Project $project): void
{
    $milestones = DB::table('milestones')
        ->where('project_id', $project->id)
        ->orderBy('id')
        ->lockForUpdate()
        ->get([
            'id',
            'name',
            'status',
        ]);

    $requiredMilestones = $milestones->where(
        'status',
        '!=',
        'cancelled'
    );

    if ($requiredMilestones->isEmpty()) {
        throw ValidationException::withMessages([
            'milestones' => 'Project cannot be completed because no active milestones exist.',
        ]);
    }

    $incompleteMilestones = $requiredMilestones->where(
        'status',
        '!=',
        'completed'
    );

    if ($incompleteMilestones->isNotEmpty()) {
        $names = $incompleteMilestones
            ->pluck('name')
            ->implode(', ');

        throw ValidationException::withMessages([
            'milestones' => "The following milestones are not completed: {$names}.",
        ]);
    }
}

/**
 * Convert DECIMAL(5,2) to integer hundredths without float arithmetic.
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
     * Validate project input.
     */
    private function validateProjectData(
        array $data,
        ?int $projectId = null
    ): array {
        $rules = [
            'project_code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('projects', 'project_code')
                    ->ignore($projectId),
            ],

            'name' => [
                'required',
                'string',
                'max:150',
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'objectives' => [
                'nullable',
                'string',
            ],

            'scope' => [
                'nullable',
                'string',
            ],

            'project_manager_id' => [
                'required',
                'integer',
                'exists:employees,id',
            ],

            'start_date' => [
                'required',
                'date',
            ],

            'end_date' => [
                'required',
                'date',
                'after_or_equal:start_date',
            ],

            'actual_end_date' => [
                'nullable',
                'date',
                'after_or_equal:start_date',
            ],

            'priority' => [
                'required',
                Rule::in([
                    'low',
                    'medium',
                    'high',
                    'critical',
                ]),
            ],
        ];

        return Validator::make($data, $rules)->validate();
    }

    /**
     * Ensure actor exists and is active.
     */
    private function validateActor(int $actorId): void
    {
        $actorIsActive = User::query()
            ->whereKey($actorId)
            ->where('is_active', true)
            ->exists();

        if (! $actorIsActive) {
            throw ValidationException::withMessages([
                'actor' => 'Authenticated user is invalid or inactive.',
            ]);
        }
    }

    /**
     * Ensure Project Manager is active.
     */
    private function validateActiveProjectManager(
        int $employeeId
    ): void {
        $isActive = Employee::query()
            ->whereKey($employeeId)
            ->where('is_active', true)
            ->exists();

        if (! $isActive) {
            throw ValidationException::withMessages([
                'project_manager_id' => 'Project Manager must be an active employee.',
            ]);
        }
    }

    /**
     * Get selected project fields for audit.
     */
    private function auditValues(
        Project $project,
        array $fields
    ): array {
        $values = [];

        foreach ($fields as $field) {
            $values[$field] = $project->getAttributes()[$field] ?? null;
        }

        return $values;
    }

    /**
     * Store immutable audit record.
     */
    private function writeAudit(
        Project $project,
        int $actorId,
        string $action,
        ?array $oldValues,
        ?array $newValues,
        ?array $metadata = null
    ): ProjectAudit {
        return ProjectAudit::create([
            'project_id' => $project->id,
            'user_id' => $actorId,
            'action' => $action,
            'entity_type' => Project::class,
            'entity_id' => $project->id,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'metadata' => $metadata,
        ]);
    }
}