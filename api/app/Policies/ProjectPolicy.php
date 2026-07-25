<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;

class ProjectPolicy
{
    public function viewAny(User $user): bool
    {
        return (bool) $user->current_workspace_id;
    }

    public function view(User $user, Project $project): bool
    {
        return $user->isMemberOf($project->workspace);
    }

    public function create(User $user): bool
    {
        return (bool) $user->current_workspace_id;
    }

    public function update(User $user, Project $project): bool
    {
        return $user->isMemberOf($project->workspace);
    }

    public function delete(User $user, Project $project): bool
    {
        return $user->canManage($project->workspace) || $project->created_by === $user->id;
    }
}
