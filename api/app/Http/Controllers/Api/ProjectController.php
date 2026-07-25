<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProjectResource;
use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\Workspace;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Project::class);

        /** @var Workspace $workspace */
        $workspace = $request->attributes->get('workspace');

        $query = Project::query()
            ->with(['creator'])
            ->withCount('tasks')
            ->where('workspace_id', $workspace->id);

        if ($search = $request->string('search')->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        } else {
            $query->where('status', '!=', 'archived');
        }

        $projects = $query->latest()->paginate((int) $request->integer('per_page', 12));

        return ProjectResource::collection($projects);
    }

    public function store(Request $request)
    {
        $this->authorize('create', Project::class);

        /** @var Workspace $workspace */
        $workspace = $request->attributes->get('workspace');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string'],
            'color' => ['nullable', 'string', 'max:20'],
        ]);

        $project = Project::query()->create([
            ...$data,
            'workspace_id' => $workspace->id,
            'created_by' => $request->user()->id,
            'status' => 'active',
            'color' => $data['color'] ?? '#1f6f63',
        ]);

        ActivityLog::query()->create([
            'workspace_id' => $workspace->id,
            'user_id' => $request->user()->id,
            'action' => 'project.created',
            'subject_type' => Project::class,
            'subject_id' => $project->id,
            'properties' => ['name' => $project->name],
        ]);

        return (new ProjectResource($project->load('creator')->loadCount('tasks')))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Project $project)
    {
        $this->authorize('view', $project);
        $this->assertWorkspace($request, $project->workspace_id);

        return new ProjectResource(
            $project->load(['creator', 'tasks.assignee'])->loadCount('tasks')
        );
    }

    public function update(Request $request, Project $project)
    {
        $this->authorize('update', $project);
        $this->assertWorkspace($request, $project->workspace_id);

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:160'],
            'description' => ['nullable', 'string'],
            'color' => ['nullable', 'string', 'max:20'],
            'status' => ['sometimes', 'in:active,archived'],
        ]);

        $project->update($data);

        ActivityLog::query()->create([
            'workspace_id' => $project->workspace_id,
            'user_id' => $request->user()->id,
            'action' => 'project.updated',
            'subject_type' => Project::class,
            'subject_id' => $project->id,
            'properties' => $data,
        ]);

        return new ProjectResource($project->fresh(['creator'])->loadCount('tasks'));
    }

    public function destroy(Request $request, Project $project)
    {
        $this->authorize('delete', $project);
        $this->assertWorkspace($request, $project->workspace_id);

        $project->delete();

        return response()->json(['message' => 'Project deleted']);
    }

    protected function assertWorkspace(Request $request, int $workspaceId): void
    {
        /** @var Workspace $workspace */
        $workspace = $request->attributes->get('workspace');
        if ($workspace->id !== $workspaceId) {
            abort(403, 'Project does not belong to the current workspace.');
        }
    }
}
