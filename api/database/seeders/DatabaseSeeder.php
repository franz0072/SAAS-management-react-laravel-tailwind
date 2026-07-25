<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\Workspace;
use App\Services\WorkspaceService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $owner = User::query()->create([
            'name' => 'Demo Owner',
            'email' => 'demo@flowboard.test',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        $member = User::query()->create([
            'name' => 'Alex Member',
            'email' => 'alex@flowboard.test',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        /** @var WorkspaceService $workspaces */
        $workspaces = app(WorkspaceService::class);
        $workspace = $workspaces->createForOwner($owner, 'Acme Studio');

        $workspace->users()->attach($member->id, ['role' => 'member']);
        $member->forceFill(['current_workspace_id' => $workspace->id])->save();

        $website = Project::query()->create([
            'workspace_id' => $workspace->id,
            'created_by' => $owner->id,
            'name' => 'Marketing Website',
            'description' => 'Launch the new marketing site and landing pages.',
            'status' => 'active',
            'color' => '#1f6f63',
        ]);

        $mobile = Project::query()->create([
            'workspace_id' => $workspace->id,
            'created_by' => $owner->id,
            'name' => 'Mobile App MVP',
            'description' => 'Ship the first customer-facing mobile experience.',
            'status' => 'active',
            'color' => '#a8844f',
        ]);

        $seedTasks = [
            [$website, 'Draft homepage wireframes', 'backlog', 'medium', null],
            [$website, 'Build hero section', 'todo', 'high', $member->id],
            [$website, 'Connect contact form API', 'in_progress', 'high', $owner->id],
            [$website, 'QA responsive breakpoints', 'done', 'medium', $member->id],
            [$mobile, 'Define MVP user stories', 'todo', 'urgent', $owner->id],
            [$mobile, 'Auth screens', 'in_progress', 'high', $member->id],
            [$mobile, 'Push notification research', 'backlog', 'low', null],
        ];

        foreach ($seedTasks as $i => [$project, $title, $status, $priority, $assigneeId]) {
            Task::query()->create([
                'workspace_id' => $workspace->id,
                'project_id' => $project->id,
                'created_by' => $owner->id,
                'assignee_id' => $assigneeId,
                'title' => $title,
                'description' => 'Seeded demo task for FlowBoard portfolio walkthrough.',
                'status' => $status,
                'priority' => $priority,
                'due_date' => now()->addDays($i + 2)->toDateString(),
                'position' => $i,
            ]);
        }

        ActivityLog::query()->create([
            'workspace_id' => $workspace->id,
            'user_id' => $owner->id,
            'action' => 'workspace.seeded',
            'subject_type' => Workspace::class,
            'subject_id' => $workspace->id,
            'properties' => ['message' => 'Demo workspace ready'],
        ]);
    }
}
