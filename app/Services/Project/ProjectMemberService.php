<?php

namespace App\Services\Project;

use App\Models\Organization\Employee;
use App\Models\Project\Project;
use App\Models\Project\ProjectAudit;
use App\Models\Project\ProjectMember;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ProjectMemberService
{
    /**
     * Add an employee to a project.
     */
    public function create(
        int $projectId,
        int $employeeId,
        string $memberRole,
        string $joinedAt,
        int $actorId
    ): ProjectMember {
        return DB::transaction(function () use (
            $projectId,
            $employeeId,
            $memberRole,
            $joinedAt,
            $actorId
        ) {
            $project = $this->lockProject($projectId);

            $this->validateActor($actorId);
            $this->validateProjectMutable($project);

            $validated = Validator::make([
                'member_role' => $memberRole,
                'joined_at' => $joinedAt,
            ], [
                'member_role' => [
                    'required',
                    'string',
                    'max:30',
                ],
                'joined_at' => [
                    'required',
                    'date_format:Y-m-d',
                ],
            ])->validate();

            $employee = Employee::query()
                ->lockForUpdate()
                ->findOrFail($employeeId);

            if (! $employee->is_active) {
                throw ValidationException::withMessages([
                    'employee_id' => 'Only active employees can join a project.',
                ]);
            }

            $departmentId = (int) $employee->department_id;

            if (! $departmentId) {
                throw ValidationException::withMessages([
                    'employee_id' => 'Employee must have an assigned department.',
                ]);
            }

            $this->validateParticipatingDepartment(
                $project->id,
                $departmentId
            );

            $alreadyActive = ProjectMember::query()
                ->where('project_id', $project->id)
                ->where('employee_id', $employee->id)
                ->whereNull('left_at')
                ->exists();

            if ($alreadyActive) {
                throw ValidationException::withMessages([
                    'employee_id' => 'Employee is already an active member of this project.',
                ]);
            }

            $membership = ProjectMember::create([
                'project_id' => $project->id,
                'employee_id' => $employee->id,
                'department_id' => $departmentId,
                'member_role' => $validated['member_role'],
                'joined_at' => $validated['joined_at'],
                'left_at' => null,
            ]);

            $this->writeAudit(
                project: $project,
                actorId: $actorId,
                membership: $membership,
                action: 'project_member.created',
                oldValues: null,
                newValues: [
                    'employee_id' => $membership->employee_id,
                    'department_id' => $membership->department_id,
                    'member_role' => $membership->member_role,
                    'joined_at' => $membership->joined_at->toDateString(),
                    'left_at' => null,
                ]
            );

            return $membership->fresh([
                'project',
                'employee',
                'department',
            ]);
        });
    }

    /**
     * Update an active member's project role.
     */
    public function updateRole(
        int $projectMemberId,
        string $memberRole,
        int $actorId
    ): ProjectMember {
        return DB::transaction(function () use (
            $projectMemberId,
            $memberRole,
            $actorId
        ) {
            $membershipReference = ProjectMember::query()
                ->findOrFail($projectMemberId);

            $project = $this->lockProject(
                (int) $membershipReference->project_id
            );

            $membership = ProjectMember::query()
                ->lockForUpdate()
                ->findOrFail($projectMemberId);

            $this->validateActor($actorId);
            $this->validateProjectMutable($project);

            if ($membership->left_at !== null) {
                throw ValidationException::withMessages([
                    'project_member' => 'The role of an inactive membership cannot be changed.',
                ]);
            }

            $validated = Validator::make([
                'member_role' => $memberRole,
            ], [
                'member_role' => [
                    'required',
                    'string',
                    'max:30',
                ],
            ])->validate();

            $oldRole = $membership->member_role;
            $newRole = $validated['member_role'];

            if ($oldRole !== $newRole) {
                $membership->member_role = $newRole;
                $membership->save();

                $this->writeAudit(
                    project: $project,
                    actorId: $actorId,
                    membership: $membership,
                    action: 'project_member.role_updated',
                    oldValues: [
                        'member_role' => $oldRole,
                    ],
                    newValues: [
                        'member_role' => $newRole,
                    ]
                );
            }

            return $membership->fresh([
                'project',
                'employee',
                'department',
            ]);
        });
    }

    /**
     * End an active project membership.
     */
    public function leave(
        int $projectMemberId,
        int $actorId,
        ?string $leftAt = null
    ): ProjectMember {
        return DB::transaction(function () use (
            $projectMemberId,
            $actorId,
            $leftAt
        ) {
            $membershipReference = ProjectMember::query()
                ->findOrFail($projectMemberId);

            $project = $this->lockProject(
                (int) $membershipReference->project_id
            );

            $membership = ProjectMember::query()
                ->lockForUpdate()
                ->findOrFail($projectMemberId);

            $this->validateActor($actorId);
            $this->validateProjectMutable($project);

            if ($membership->left_at !== null) {
                throw ValidationException::withMessages([
                    'project_member' => 'This membership has already ended.',
                ]);
            }

            $date = $leftAt ?? now()->toDateString();

            $validated = Validator::make([
                'left_at' => $date,
            ], [
                'left_at' => [
                    'required',
                    'date_format:Y-m-d',
                    'after_or_equal:' . $membership->joined_at->toDateString(),
                ],
            ])->validate();

            $oldValues = [
                'left_at' => null,
            ];

            $membership->left_at = $validated['left_at'];
            $membership->save();

            $this->writeAudit(
                project: $project,
                actorId: $actorId,
                membership: $membership,
                action: 'project_member.left',
                oldValues: $oldValues,
                newValues: [
                    'left_at' => $membership->left_at->toDateString(),
                ]
            );

            return $membership->fresh([
                'project',
                'employee',
                'department',
            ]);
        });
    }

    /**
     * Lock project before modifying its members.
     */
    private function lockProject(int $projectId): Project
    {
        return Project::query()
            ->lockForUpdate()
            ->findOrFail($projectId);
    }

    /**
     * Validate authenticated actor.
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
        if (in_array($project->status, ['completed', 'cancelled'], true)) {
            throw ValidationException::withMessages([
                'project' => 'Completed or cancelled projects cannot be modified.',
            ]);
        }
    }

    /**
     * Ensure employee department participates in the project.
     */
    private function validateParticipatingDepartment(
        int $projectId,
        int $departmentId
    ): void {
        $participates = DB::table('project_functions')
            ->where('project_id', $projectId)
            ->where('department_id', $departmentId)
            ->exists();

        if (! $participates) {
            throw ValidationException::withMessages([
                'employee_id' => 'Employee department has not been assigned to this project.',
            ]);
        }
    }

    /**
     * Write immutable audit record.
     */
    private function writeAudit(
        Project $project,
        int $actorId,
        ProjectMember $membership,
        string $action,
        ?array $oldValues,
        ?array $newValues
    ): ProjectAudit {
        return ProjectAudit::create([
            'project_id' => $project->id,
            'user_id' => $actorId,
            'action' => $action,
            'entity_type' => ProjectMember::class,
            'entity_id' => $membership->id,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'metadata' => [
                'source' => 'project_member_service',
            ],
        ]);
    }
}