<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\InvitationResource;
use App\Http\Resources\UserResource;
use App\Http\Resources\WorkspaceResource;
use App\Models\Workspace;
use App\Services\InvitationService;
use App\Services\WorkspaceService;
use Illuminate\Http\Request;

class WorkspaceController extends Controller
{
    public function __construct(
        private WorkspaceService $workspaces,
        private InvitationService $invitations,
    ) {}

    public function index(Request $request)
    {
        return WorkspaceResource::collection(
            $request->user()->workspaces()->with('owner')->get()
        );
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
        ]);

        $workspace = $this->workspaces->createForOwner($request->user(), $data['name']);

        return (new WorkspaceResource($workspace))->response()->setStatusCode(201);
    }

    public function current(Request $request)
    {
        $workspace = $request->attributes->get('workspace');

        return new WorkspaceResource(
            $workspace->load(['owner', 'users'])
        );
    }

    public function switch(Request $request, Workspace $workspace)
    {
        $user = $this->workspaces->switch($request->user(), $workspace);

        return new UserResource($user);
    }

    public function members(Request $request)
    {
        /** @var Workspace $workspace */
        $workspace = $request->attributes->get('workspace');

        return UserResource::collection($workspace->users()->orderBy('name')->get());
    }

    public function invite(Request $request)
    {
        /** @var Workspace $workspace */
        $workspace = $request->attributes->get('workspace');

        $data = $request->validate([
            'email' => ['required', 'email'],
            'role' => ['nullable', 'in:admin,member'],
        ]);

        $invitation = $this->invitations->invite(
            $workspace,
            $request->user(),
            $data['email'],
            $data['role'] ?? 'member',
        );

        return (new InvitationResource($invitation))->response()->setStatusCode(201);
    }

    public function invitations(Request $request)
    {
        /** @var Workspace $workspace */
        $workspace = $request->attributes->get('workspace');

        return InvitationResource::collection(
            $workspace->invitations()->whereNull('accepted_at')->latest()->get()
        );
    }

    public function acceptInvite(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
        ]);

        $workspace = $this->invitations->accept($data['token'], $request->user());

        return new WorkspaceResource($workspace);
    }
}
