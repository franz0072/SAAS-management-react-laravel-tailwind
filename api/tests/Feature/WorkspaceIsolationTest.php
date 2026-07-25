<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use App\Services\WorkspaceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class WorkspaceIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_cannot_see_other_workspace_projects(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();

        $aliceWs = app(WorkspaceService::class)->createForOwner($alice, 'Alice Co');
        $bobWs = app(WorkspaceService::class)->createForOwner($bob, 'Bob Co');

        Project::query()->create([
            'workspace_id' => $bobWs->id,
            'created_by' => $bob->id,
            'name' => 'Secret Project',
            'status' => 'active',
        ]);

        Sanctum::actingAs($alice);

        $response = $this->getJson('/api/projects');

        $response->assertOk();
        $this->assertSame(0, $response->json('meta.total') ?? count($response->json('data')));
        $names = collect($response->json('data'))->pluck('name');
        $this->assertFalse($names->contains('Secret Project'));
    }

    public function test_member_can_create_project_in_own_workspace(): void
    {
        $user = User::factory()->create();
        app(WorkspaceService::class)->createForOwner($user, 'Build Co');

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/projects', [
            'name' => 'Website Redesign',
            'description' => 'Public site refresh',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Website Redesign');
    }

    public function test_task_crud_within_workspace(): void
    {
        $user = User::factory()->create();
        $workspace = app(WorkspaceService::class)->createForOwner($user, 'Task Co');

        $project = Project::query()->create([
            'workspace_id' => $workspace->id,
            'created_by' => $user->id,
            'name' => 'Alpha',
            'status' => 'active',
        ]);

        Sanctum::actingAs($user);

        $create = $this->postJson('/api/tasks', [
            'project_id' => $project->id,
            'title' => 'First task',
            'priority' => 'high',
        ]);

        $create->assertCreated()->assertJsonPath('data.title', 'First task');
        $taskId = $create->json('data.id');

        $move = $this->postJson("/api/tasks/{$taskId}/move", [
            'status' => 'in_progress',
        ]);

        $move->assertOk()->assertJsonPath('data.status', 'in_progress');
    }
}
