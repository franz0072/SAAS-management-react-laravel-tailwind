<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TaskService
{
    public function move(Task $task, string $status, ?int $position = null): Task
    {
        if (! in_array($status, Task::STATUSES, true)) {
            abort(422, 'Invalid status.');
        }

        return DB::transaction(function () use ($task, $status, $position) {
            $old = $task->status;

            if ($position === null) {
                $position = (int) Task::query()
                    ->where('project_id', $task->project_id)
                    ->where('status', $status)
                    ->max('position') + 1;
            }

            $task->update([
                'status' => $status,
                'position' => $position,
            ]);

            ActivityLog::query()->create([
                'workspace_id' => $task->workspace_id,
                'user_id' => auth()->id(),
                'action' => 'task.moved',
                'subject_type' => Task::class,
                'subject_id' => $task->id,
                'properties' => [
                    'from' => $old,
                    'to' => $status,
                    'title' => $task->title,
                ],
            ]);

            return $task->fresh(['assignee', 'creator', 'project']);
        });
    }

    public function logCreated(Task $task, User $user): void
    {
        ActivityLog::query()->create([
            'workspace_id' => $task->workspace_id,
            'user_id' => $user->id,
            'action' => 'task.created',
            'subject_type' => Task::class,
            'subject_id' => $task->id,
            'properties' => ['title' => $task->title],
        ]);
    }
}
