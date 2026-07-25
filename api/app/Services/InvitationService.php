<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Invitation;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Support\Str;

class InvitationService
{
    public function invite(Workspace $workspace, User $inviter, string $email, string $role = 'member'): Invitation
    {
        if (! $inviter->canManage($workspace)) {
            abort(403, 'Only owners and admins can invite members.');
        }

        if (! in_array($role, ['admin', 'member'], true)) {
            abort(422, 'Invalid role.');
        }

        $existingUser = User::query()->where('email', $email)->first();
        if ($existingUser && $existingUser->isMemberOf($workspace)) {
            abort(422, 'User is already a workspace member.');
        }

        Invitation::query()
            ->where('workspace_id', $workspace->id)
            ->where('email', $email)
            ->whereNull('accepted_at')
            ->delete();

        $invitation = Invitation::query()->create([
            'workspace_id' => $workspace->id,
            'invited_by' => $inviter->id,
            'email' => $email,
            'role' => $role,
            'token' => Str::random(48),
            'expires_at' => now()->addDays(7),
        ]);

        ActivityLog::query()->create([
            'workspace_id' => $workspace->id,
            'user_id' => $inviter->id,
            'action' => 'invitation.sent',
            'subject_type' => Invitation::class,
            'subject_id' => $invitation->id,
            'properties' => ['email' => $email, 'role' => $role],
        ]);

        return $invitation;
    }

    public function accept(string $token, User $user): Workspace
    {
        $invitation = Invitation::query()->where('token', $token)->firstOrFail();

        if ($invitation->isAccepted()) {
            abort(422, 'Invitation already accepted.');
        }

        if ($invitation->isExpired()) {
            abort(422, 'Invitation has expired.');
        }

        if (strcasecmp($invitation->email, $user->email) !== 0) {
            abort(403, 'This invitation was sent to a different email address.');
        }

        $workspace = $invitation->workspace;

        if (! $user->isMemberOf($workspace)) {
            $workspace->users()->attach($user->id, ['role' => $invitation->role]);
        }

        $invitation->forceFill(['accepted_at' => now()])->save();

        if (! $user->current_workspace_id) {
            $user->forceFill(['current_workspace_id' => $workspace->id])->save();
        }

        ActivityLog::query()->create([
            'workspace_id' => $workspace->id,
            'user_id' => $user->id,
            'action' => 'invitation.accepted',
            'subject_type' => Invitation::class,
            'subject_id' => $invitation->id,
            'properties' => ['email' => $user->email],
        ]);

        return $workspace->load('users');
    }
}
