<?php

namespace App\Services\Project;

use App\Models\Organization\Employee;
use App\Models\Project\Project;
use App\Models\Project\ProjectAudit;
use App\Models\Project\ProjectFunction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProjectFunctionService
{
    /**
     * Add a department/function to a project.
     */
    public function create(
        int $projectId,
        int $departmentId,
        int $functionLeadId,
        int $actorId
    ): ProjectFunction {
        return DB::transaction(function () use (
            $projectId,
            $departmentId,
            $functionLeadId,
            $actorId
        ) {
            $project = $this->lockProject($projectId);

            $this->validateActor($actorId);
            $this->validateProjectMutable($project);

            $this->validateDepartment($departmentId);
            $this->validateFunctionLead(
                $functionLeadId,
                $departmentId
            );

            $exists = ProjectFunction::query()
                ->where('project_id', $projectId)
                ->where('department_id', $departmentId)
                ->exists();

            if ($exists) {
                throw ValidationException::withMessages([
                    'department_id' => 'This department is already assigned to the project.',
                ]);
            }

            $function = ProjectFunction::create([
                'project_id' => $projectId,
                'department_id' => $departmentId,
                'function_lead_id' => $functionLeadId,
            ]);

            $this->writeAudit(
                $project,
                $actorId,
                'project_function.created',
                null,
                [
                    'department_id' => $departmentId,
                    'function_lead_id' => $functionLeadId,
                ]
            );

            return $function->fresh([
                'project',
                'department',
                'functionLead',
            ]);
        });
    }

    /**
     * Update department assignment or Function Lead.
     */
    public function update(
        int $projectFunctionId,
        array $data,
        int $actorId
    ): ProjectFunction {
        return DB::transaction(function () use (
            $projectFunctionId,
            $data,
            $actorId
        ) {
            $function = ProjectFunction::query()
                ->lockForUpdate()
                ->findOrFail($projectFunctionId);

            $project = $this->lockProject(
                (int) $function->project_id
            );

            $this->validateActor($actorId);
            $this->validateProjectMutable($project);

            $newDepartmentId = (int) (
                $data['department_id'] ?? $function->department_id
            );

            $newLeadId = (int) (
                $data['function_lead_id'] ?? $function->function_lead_id
            );

            $this->validateDepartment($newDepartmentId);

            $this->validateFunctionLead(
                $newLeadId,
                $newDepartmentId
            );

            if ($newDepartmentId !== (int) $function->department_id) {
                $duplicate = ProjectFunction::query()
                    ->where('project_id', $project->id)
                    ->where('department_id', $newDepartmentId)
                    ->whereKeyNot($function->id)
                    ->exists();

                if ($duplicate) {
                    throw ValidationException::withMessages([
                        'department_id' => 'This department is already assigned to the project.',
                    ]);
                }

                $this->validateNoActiveMembers(
                    $project->id,
                    (int) $function->department_id
                );
            }

            $oldValues = [
                'department_id' => (int) $function->department_id,
                'function_lead_id' => (int) $function->function_lead_id,
            ];

            $function->department_id = $newDepartmentId;
            $function->function_lead_id = $newLeadId;

            if ($function->isDirty()) {
                $function->save();

                $this->writeAudit(
                    $project,
                    $actorId,
                    'project_function.updated',
                    $oldValues,
                    [
                        'department_id' => $newDepartmentId,
                        'function_lead_id' => $newLeadId,
                    ],
                    [
                        'source' => 'project_function_service',
                    ]
                );
            }

            return $function->fresh([
                'project',
                'department',
                'functionLead',
            ]);
        });
    }

    /**
     * Remove a department/function from a project.
     */
    public function delete(
        int $projectFunctionId,
        int $actorId
    ): void {
        DB::transaction(function () use (
            $projectFunctionId,
            $actorId
        ) {
            $function = ProjectFunction::query()
                ->lockForUpdate()
                ->findOrFail($projectFunctionId);

            $project = $this->lockProject(
                (int) $function->project_id
            );

            $this->validateActor($actorId);
            $this->validateProjectMutable($project);

            $this->validateNoActiveMembers(
                $project->id,
                (int) $function->department_id
            );

            $oldValues = [
                'department_id' => (int) $function->department_id,
                'function_lead_id' => (int) $function->function_lead_id,
            ];

            $this->writeAudit(
                $project,
                $actorId,
                'project_function.deleted',
                $oldValues,
                null,
                [
                    'source' => 'project_function_service',
                ]
            );

            $function->delete();
        });
    }

    /**
     * Lock project row for consistent operations.
     */
    private function lockProject(int $projectId): Project
    {
        return Project::query()
            ->lockForUpdate()
            ->findOrFail($projectId);
    }

    /**
     * Ensure actor exists and is active.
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
     * Prevent modifications to terminal projects.
     */
    private function validateProjectMutable(Project $project): void
    {
        if (in_array($project->status, ['completed', 'cancelled'], true)) {
            throw ValidationException::withMessages([
                'project' => 'Completed or cancelled projects cannot be modified.',
            ]);
        }
    }

    /**
     * Department must be an active direct child of IT Department.
     */
    private function validateDepartment(int $departmentId): void
    {
        $rootDepartmentId = DB::table('departments')
            ->whereNull('parent_department_id')
            ->where('name', 'IT Department')
            ->where('is_active', true)
            ->value('id');

        if (! $rootDepartmentId) {
            throw new \RuntimeException(
                'Active IT Department root was not found.'
            );
        }

        $valid = DB::table('departments')
            ->where('id', $departmentId)
            ->where('parent_department_id', $rootDepartmentId)
            ->where('is_active', true)
            ->exists();

        if (! $valid) {
            throw ValidationException::withMessages([
                'department_id' => 'Department must be an active child department of IT Department.',
            ]);
        }
    }

    /**
     * Function Lead must be active and belong to assigned department.
     */
    private function validateFunctionLead(
        int $employeeId,
        int $departmentId
    ): void {
        $valid = Employee::query()
            ->whereKey($employeeId)
            ->where('is_active', true)
            ->where('department_id', $departmentId)
            ->exists();

        if (! $valid) {
            throw ValidationException::withMessages([
                'function_lead_id' => 'Function Lead must be an active employee in the assigned department.',
            ]);
        }
    }

    /**
     * Prevent department removal while active project members remain.
     */
    private function validateNoActiveMembers(
        int $projectId,
        int $departmentId
    ): void {
        $hasActiveMembers = DB::table('project_members')
            ->where('project_id', $projectId)
            ->where('department_id', $departmentId)
            ->whereNull('left_at')
            ->exists();

        if ($hasActiveMembers) {
            throw ValidationException::withMessages([
                'department_id' => 'Department cannot be removed while active project members are assigned to it.',
            ]);
        }
    }

    /**
     * Write immutable project audit record.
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
            'entity_type' => ProjectFunction::class,
            'entity_id' => $this->resolveEntityId(
                $project,
                $action,
                $newValues,
                $oldValues
            ),
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'metadata' => $metadata,
        ]);
    }

    /**
     * Resolve entity ID from function data.
     */
    private function resolveEntityId(
        Project $project,
        string $action,
        ?array $newValues,
        ?array $oldValues
    ): ?int {
        $departmentId = $newValues['department_id']
            ?? $oldValues['department_id']
            ?? null;

        if ($departmentId === null) {
            return null;
        }

        return ProjectFunction::query()
            ->where('project_id', $project->id)
            ->where('department_id', $departmentId)
            ->value('id');
    }
}