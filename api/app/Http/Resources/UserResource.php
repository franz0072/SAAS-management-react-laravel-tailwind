<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\User */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'current_workspace_id' => $this->current_workspace_id,
            'role' => $this->whenPivotLoaded('workspace_user', fn () => $this->pivot->role),
            'current_workspace' => new WorkspaceResource($this->whenLoaded('currentWorkspace')),
            'workspaces' => WorkspaceResource::collection($this->whenLoaded('workspaces')),
            'created_at' => $this->created_at,
        ];
    }
}
