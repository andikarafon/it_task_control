<?php

namespace App\Policies;

use App\Models\Organization\Employee;
use App\Models\Project\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class ProjectPolicy
{
    /**
     * Role Head of Department dan kode departemennya.
     */
    private const DEPARTMENT_HEAD_ROLES = [
        'Head Software Development' => 'SD',
        'Head System Analysis' => 'SA',
        'Head Infrastructure' => 'INF',
    ];

    /**
     * Memeriksa apakah user aktif dan memiliki employee aktif.
     */
    private function activeEmployee(User $user): ?Employee
    {
        if (! $user->is_active) {
            return null;
        }

        $employee = $user->employee;

        if (! $employee || ! $employee->is_active) {
            return null;
        }

        return $employee;
    }

    /**
     * Menghasilkan query project sesuai cakupan akses user.
     *
     * Jika user mempunyai lebih dari satu role,
     * cakupan aksesnya merupakan gabungan dari role tersebut.
     */
    public function visibleProjects(User $user): Builder
    {
        $query = Project::query();

        if (! $user->is_active) {
            return $query->whereRaw('1 = 0');
        }

        // Head of IT Department dapat melihat seluruh project.
        if ($user->hasRole('Head of IT Department')) {
            return $query;
        }

        $employee = $this->activeEmployee($user);

        if (! $employee) {
            return $query->whereRaw('1 = 0');
        }

        $departmentHeadRoles = self::DEPARTMENT_HEAD_ROLES;

        return $query->where(function (Builder $scope) use (
            $user,
            $employee,
            $departmentHeadRoles
        ) {
            $hasScope = false;

            // Head of Department:
            // Project harus melibatkan departemen employee.
            foreach ($departmentHeadRoles as $role => $departmentCode) {
                if (
                    $user->hasRole($role)
                    && $employee->department
                    && $employee->department->code === $departmentCode
                ) {
                    $departmentId = $employee->department_id;

                    if ($hasScope) {
                        $scope->orWhereHas(
                            'projectFunctions',
                            fn (Builder $q) => $q->where(
                                'department_id',
                                $departmentId
                            )
                        );
                    } else {
                        $scope->whereHas(
                            'projectFunctions',
                            fn (Builder $q) => $q->where(
                                'department_id',
                                $departmentId
                            )
                        );
                    }

                    $hasScope = true;
                }
            }

            // Project Manager:
            // Hanya project yang dikelola employee tersebut.
            if ($user->hasRole('Project Manager')) {
                if ($hasScope) {
                    $scope->orWhere('project_manager_id', $employee->id);
                } else {
                    $scope->where('project_manager_id', $employee->id);
                }

                $hasScope = true;
            }

            // Team Member:
            // Hanya project dengan keanggotaan aktif.
            if ($user->hasRole('Team Member')) {
                $membershipQuery = fn (Builder $q) => $q
                    ->where('employee_id', $employee->id)
                    ->whereNull('left_at');

                if ($hasScope) {
                    $scope->orWhereHas(
                        'projectMembers',
                        $membershipQuery
                    );
                } else {
                    $scope->whereHas(
                        'projectMembers',
                        $membershipQuery
                    );
                }

                $hasScope = true;
            }

            if (! $hasScope) {
                $scope->whereRaw('1 = 0');
            }
        });
    }

    /**
     * Melihat daftar project.
     */
    public function viewAny(User $user): bool
    {
        return $user->is_active
            && $user->can('project.view')
            && (
                $user->hasRole('Head of IT Department')
                || $this->activeEmployee($user) !== null
            );
    }

    /**
     * Melihat detail project.
     */
    public function view(User $user, Project $project): bool
    {
        if (! $user->can('project.view')) {
            return false;
        }

        return $this->visibleProjects($user)
            ->whereKey($project->getKey())
            ->exists();
    }

    /**
     * Membuat project.
     */
    public function create(User $user): bool
    {
        return $user->is_active
            && $user->can('project.create')
            && (
                $user->hasRole('Head of IT Department')
                || $user->hasRole('Project Manager')
            )
            && $this->activeEmployee($user) !== null;
    }

    /**
     * Mengubah project.
     */
    public function update(User $user, Project $project): bool
    {
        return $user->can('project.update')
            && $this->visibleProjects($user)
                ->whereKey($project->getKey())
                ->exists();
    }

    /**
     * Menghapus project.
     */
    public function delete(User $user, Project $project): bool
    {
        return $user->can('project.delete')
            && $this->visibleProjects($user)
                ->whereKey($project->getKey())
                ->exists();
    }

    /**
     * Mengelola anggota project.
     */
    public function manageMembers(User $user, Project $project): bool
    {
        return $user->can('project.manage_members')
            && $this->visibleProjects($user)
                ->whereKey($project->getKey())
                ->exists();
    }

    /**
     * Mengubah lifecycle status project.
     */
    public function close(User $user, Project $project): bool
    {
        return $user->can('project.close')
            && $this->visibleProjects($user)
                ->whereKey($project->getKey())
                ->exists();
    }
}
