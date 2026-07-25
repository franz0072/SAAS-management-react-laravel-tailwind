<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\AttachmentResource;
use App\Http\Resources\TaskCommentResource;
use App\Http\Resources\TaskResource;
use App\Models\Attachment;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\Workspace;
use App\Services\TaskService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class TaskController extends Controller
{
    public function __construct(private TaskService $tasks) {}

    public function index(Request $request)
    {
        /** @var Workspace $workspace */
        $workspace = $request->attributes->get('workspace');

        $query = Task::query()
            ->with(['assignee', 'creator', 'project'])
            ->where('workspace_id', $workspace->id);

        if ($projectId = $request->integer('project_id')) {
            $query->where('project_id', $projectId);
        }

        if ($status = $request->string('status')->toString()) {
            $query->where('status', $status);
        }

        if ($priority = $request->string('priority')->toString()) {
            $query->where('priority', $priority);
        }

        if ($search = $request->string('search')->toString()) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $tasks = $query->orderBy('position')->orderByDesc('id')->paginate(
            (int) $request->integer('per_page', 50)
        );

        return TaskResource::collection($tasks);
    }

    public function board(Request $request, Project $project)
    {
        $this->authorize('view', $project);
        $this->assertWorkspace($request, $project->workspace_id);

        $tasks = Task::query()
            ->with(['assignee', 'creator'])
            ->where('project_id', $project->id)
            ->orderBy('position')
            ->get()
            ->groupBy('status');

        $columns = [];
        foreach (Task::STATUSES as $status) {
            $columns[$status] = TaskResource::collection($tasks->get($status, collect()));
        }

        return response()->json(['columns' => $columns]);
    }

    public function store(Request $request)
    {
        $this->authorize('create', Task::class);

        /** @var Workspace $workspace */
        $workspace = $request->attributes->get('workspace');

        $data = $request->validate([
            'project_id' => [
                'required',
                Rule::exists('projects', 'id')->where(fn ($q) => $q->where('workspace_id', $workspace->id)),
            ],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'status' => ['nullable', Rule::in(Task::STATUSES)],
            'priority' => ['nullable', Rule::in(Task::PRIORITIES)],
            'assignee_id' => ['nullable', 'exists:users,id'],
            'due_date' => ['nullable', 'date'],
        ]);

        if (! empty($data['assignee_id'])) {
            $this->assertMember($workspace, (int) $data['assignee_id']);
        }

        $status = $data['status'] ?? 'backlog';
        $position = (int) Task::query()
            ->where('project_id', $data['project_id'])
            ->where('status', $status)
            ->max('position') + 1;

        $task = Task::query()->create([
            ...$data,
            'workspace_id' => $workspace->id,
            'created_by' => $request->user()->id,
            'status' => $status,
            'priority' => $data['priority'] ?? 'medium',
            'position' => $position,
        ]);

        $this->tasks->logCreated($task, $request->user());

        return (new TaskResource($task->load(['assignee', 'creator', 'project'])))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Task $task)
    {
        $this->authorize('view', $task);
        $this->assertWorkspace($request, $task->workspace_id);

        return new TaskResource(
            $task->load(['assignee', 'creator', 'project', 'comments.user', 'attachments.user'])
        );
    }

    public function update(Request $request, Task $task)
    {
        $this->authorize('update', $task);
        $this->assertWorkspace($request, $task->workspace_id);

        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'priority' => ['sometimes', Rule::in(Task::PRIORITIES)],
            'assignee_id' => ['nullable', 'exists:users,id'],
            'due_date' => ['nullable', 'date'],
            'status' => ['sometimes', Rule::in(Task::STATUSES)],
            'position' => ['sometimes', 'integer', 'min:0'],
        ]);

        if (array_key_exists('assignee_id', $data) && $data['assignee_id']) {
            $this->assertMember($task->workspace, (int) $data['assignee_id']);
        }

        if (isset($data['status']) && $data['status'] !== $task->status) {
            $task = $this->tasks->move($task, $data['status'], $data['position'] ?? null);
            unset($data['status'], $data['position']);
        }

        if ($data !== []) {
            $task->update($data);
        }

        return new TaskResource($task->fresh(['assignee', 'creator', 'project']));
    }

    public function move(Request $request, Task $task)
    {
        $this->authorize('update', $task);
        $this->assertWorkspace($request, $task->workspace_id);

        $data = $request->validate([
            'status' => ['required', Rule::in(Task::STATUSES)],
            'position' => ['nullable', 'integer', 'min:0'],
        ]);

        $task = $this->tasks->move($task, $data['status'], $data['position'] ?? null);

        return new TaskResource($task);
    }

    public function destroy(Request $request, Task $task)
    {
        $this->authorize('delete', $task);
        $this->assertWorkspace($request, $task->workspace_id);

        $task->delete();

        return response()->json(['message' => 'Task deleted']);
    }

    public function addComment(Request $request, Task $task)
    {
        $this->authorize('view', $task);
        $this->assertWorkspace($request, $task->workspace_id);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $comment = TaskComment::query()->create([
            'task_id' => $task->id,
            'user_id' => $request->user()->id,
            'body' => $data['body'],
        ]);

        return (new TaskCommentResource($comment->load('user')))->response()->setStatusCode(201);
    }

    public function addAttachment(Request $request, Task $task)
    {
        $this->authorize('view', $task);
        $this->assertWorkspace($request, $task->workspace_id);

        $request->validate([
            'file' => ['required', 'file', 'max:10240'],
        ]);

        $file = $request->file('file');
        $path = $file->store('attachments/'.$task->id, 'public');

        $attachment = Attachment::query()->create([
            'task_id' => $task->id,
            'user_id' => $request->user()->id,
            'original_name' => $file->getClientOriginalName(),
            'path' => $path,
            'mime_type' => $file->getClientMimeType(),
            'size' => $file->getSize() ?: 0,
        ]);

        return (new AttachmentResource($attachment->load('user')))->response()->setStatusCode(201);
    }

    protected function assertWorkspace(Request $request, int $workspaceId): void
    {
        /** @var Workspace $workspace */
        $workspace = $request->attributes->get('workspace');
        if ($workspace->id !== $workspaceId) {
            abort(403);
        }
    }

    protected function assertMember(Workspace $workspace, int $userId): void
    {
        if (! $workspace->users()->where('users.id', $userId)->exists()) {
            abort(422, 'Assignee must be a workspace member.');
        }
    }
}
