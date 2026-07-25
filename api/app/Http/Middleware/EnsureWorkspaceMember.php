<?php

namespace App\Http\Middleware;

use App\Models\Workspace;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureWorkspaceMember
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(401);
        }

        $workspace = $user->currentWorkspace;

        if (! $workspace) {
            $workspace = $user->workspaces()->first();
            if ($workspace) {
                $user->forceFill(['current_workspace_id' => $workspace->id])->save();
            }
        }

        if (! $workspace || ! $user->isMemberOf($workspace)) {
            abort(403, 'No active workspace. Create or join a workspace first.');
        }

        $request->attributes->set('workspace', $workspace);

        return $next($request);
    }
}
