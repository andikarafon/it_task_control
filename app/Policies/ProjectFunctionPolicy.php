<?php

namespace App\Policies;

use App\Models\Project\Project;
use App\Models\Project\ProjectFunction;
use App\Models\User;

class ProjectFunctionPolicy
{
    private function parentProject(ProjectFunction $projectFunction): ?Project
    {
        return Project::query()->find($projectFunction->project_id);
    }

    public function viewAny(User $user, Project $project): bool
    {
        return app(ProjectPolicy::class)->view($user, $project);
    }

    public function view(User $user, ProjectFunction $projectFunction): bool
    {
        $project = $this->parentProject($projectFunction);

        return $project !== null
            && app(ProjectPolicy::class)->view($user, $project);
    }

    public function create(User $user, Project $project): bool
    {
        return app(ProjectPolicy::class)->update($user, $project);
    }

    public function update(User $user, ProjectFunction $projectFunction): bool
    {
        $project = $this->parentProject($projectFunction);

        return $project !== null
            && app(ProjectPolicy::class)->update($user, $project);
    }

    public function delete(User $user, ProjectFunction $projectFunction): bool
    {
        $project = $this->parentProject($projectFunction);

        return $project !== null
            && app(ProjectPolicy::class)->update($user, $project);
    }
}
