<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ActivityLogResource;
use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\Task;
use App\Models\Workspace;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        /** @var Workspace $workspace */
        $workspace = $request->attributes->get('workspace');

        $taskCounts = Task::query()
            ->where('workspace_id', $workspace->id)
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $stats = [
            'projects' => Project::query()->where('workspace_id', $workspace->id)->where('status', 'active')->count(),
            'tasks' => Task::query()->where('workspace_id', $workspace->id)->count(),
            'pending_tasks' => Task::query()
                ->where('workspace_id', $workspace->id)
                ->whereIn('status', ['backlog', 'todo', 'in_progress'])
                ->count(),
            'completed_tasks' => (int) ($taskCounts['done'] ?? 0),
            'members' => $workspace->users()->count(),
            'tasks_by_status' => collect(Task::STATUSES)
                ->mapWithKeys(fn ($status) => [$status => (int) ($taskCounts[$status] ?? 0)]),
        ];

        $activity = ActivityLog::query()
            ->with('user')
            ->where('workspace_id', $workspace->id)
            ->latest()
            ->limit(12)
            ->get();

        return response()->json([
            'stats' => $stats,
            'activity' => ActivityLogResource::collection($activity),
        ]);
    }
}
