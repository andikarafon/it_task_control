<?php

namespace App\Policies;

use App\Models\Project\Project;
use App\Models\Project\ProjectMember;
use App\Models\User;

class ProjectMemberPolicy
{
    private function parentProject(ProjectMember $projectMember): ?Project
    {
        return Project::query()->find($projectMember->project_id);
    }

    public function viewAny(User $user, Project $project): bool
    {
        return app(ProjectPolicy::class)->view($user, $project);
    }

    public function view(User $user, ProjectMember $projectMember): bool
    {
        $project = $this->parentProject($projectMember);

        return $project !== null
            && app(ProjectPolicy::class)->view($user, $project);
    }

    public function create(User $user, Project $project): bool
    {
        return app(ProjectPolicy::class)
            ->manageMembers($user, $project);
    }

    public function updateRole(User $user, ProjectMember $projectMember): bool
    {
        $project = $this->parentProject($projectMember);

        return $project !== null
            && app(ProjectPolicy::class)
                ->manageMembers($user, $project);
    }

    public function leave(User $user, ProjectMember $projectMember): bool
    {
        $project = $this->parentProject($projectMember);

        return $project !== null
            && app(ProjectPolicy::class)
                ->manageMembers($user, $project);
    }
}
