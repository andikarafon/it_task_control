<?php

namespace App\Policies;

use App\Models\Project\Milestone;
use App\Models\Project\Project;
use App\Models\User;

class MilestonePolicy
{
    private function parentProject(Milestone $milestone): ?Project
    {
        return Project::query()->find($milestone->project_id);
    }

    public function viewAny(User $user, Project $project): bool
    {
        return app(ProjectPolicy::class)->view($user, $project);
    }

    public function view(User $user, Milestone $milestone): bool
    {
        $project = $this->parentProject($milestone);

        return $project !== null
            && app(ProjectPolicy::class)->view($user, $project);
    }

    public function create(User $user, Project $project): bool
    {
        return app(ProjectPolicy::class)->update($user, $project);
    }

    public function update(User $user, Milestone $milestone): bool
    {
        $project = $this->parentProject($milestone);

        return $project !== null
            && app(ProjectPolicy::class)->update($user, $project);
    }

    public function changeStatus(User $user, Milestone $milestone): bool
    {
        $project = $this->parentProject($milestone);

        return $project !== null
            && app(ProjectPolicy::class)->update($user, $project);
    }

    public function delete(User $user, Milestone $milestone): bool
    {
        $project = $this->parentProject($milestone);

        return $project !== null
            && app(ProjectPolicy::class)->update($user, $project);
    }
}
