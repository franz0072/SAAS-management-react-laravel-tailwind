<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;
use App\Services\WorkspaceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_with_workspace(): void
    {
        $response = $this->postJson('/api/register', [
            'name' => 'Francis',
            'email' => 'francis@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'workspace_name' => 'Hiworth Labs',
        ]);

        $response->assertCreated()
            ->assertJsonStructure(['token', 'user' => ['id', 'email', 'current_workspace']]);

        $this->assertDatabaseHas('users', ['email' => 'francis@example.com']);
        $this->assertDatabaseHas('workspaces', ['name' => 'Hiworth Labs']);
    }

    public function test_user_can_login(): void
    {
        $user = User::factory()->create([
            'email' => 'login@example.com',
            'password' => 'password',
        ]);

        app(WorkspaceService::class)->createForOwner($user, 'Login Space');

        $response = $this->postJson('/api/login', [
            'email' => 'login@example.com',
            'password' => 'password',
        ]);

        $response->assertOk()->assertJsonStructure(['token', 'user']);
    }
}
