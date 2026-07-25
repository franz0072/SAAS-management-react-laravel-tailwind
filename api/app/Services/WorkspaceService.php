<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Str;

class WorkspaceService
{
    public function createForOwner(User $user, string $name): Workspace
    {
        $slug = $this->uniqueSlug($name);

        $workspace = Workspace::query()->create([
            'name' => $name,
            'slug' => $slug,
            'owner_id' => $user->id,
        ]);

        $workspace->users()->attach($user->id, ['role' => 'owner']);

        $user->forceFill(['current_workspace_id' => $workspace->id])->save();

        ActivityLog::query()->create([
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'action' => 'workspace.created',
            'subject_type' => Workspace::class,
            'subject_id' => $workspace->id,
            'properties' => ['name' => $workspace->name],
        ]);

        return $workspace->load('users');
    }

    public function switch(User $user, Workspace $workspace): User
    {
        if (! $user->isMemberOf($workspace)) {
            abort(403, 'You are not a member of this workspace.');
        }

        $user->forceFill(['current_workspace_id' => $workspace->id])->save();

        return $user->fresh(['currentWorkspace', 'workspaces']);
    }

    protected function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'workspace';
        $slug = $base;
        $i = 1;

        while (Workspace::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
