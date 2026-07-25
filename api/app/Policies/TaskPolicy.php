<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function view(User $user, Task $task): bool
    {
        return $user->isMemberOf($task->workspace);
    }

    public function create(User $user): bool
    {
        return (bool) $user->current_workspace_id;
    }

    public function update(User $user, Task $task): bool
    {
        return $user->isMemberOf($task->workspace);
    }

    public function delete(User $user, Task $task): bool
    {
        return $user->canManage($task->workspace)
            || $task->created_by === $user->id
            || $task->assignee_id === $user->id;
    }
}
