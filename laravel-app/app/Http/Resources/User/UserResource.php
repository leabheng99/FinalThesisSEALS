<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $this->resource->loadMissing(['role', 'branch:id,branch_code,branch_name', 'teacher:id,teacher_code,full_name']);

        return [
            'id' => $this->id,
            'name' => $this->name,
            'username' => $this->username,
            'avatar' => $this->avatar,
            'role_id' => $this->role_id,
            'role' => $this->role ? ['id' => $this->role->id, 'slug' => $this->role->slug, 'name' => $this->role->name] : null,
            'branch_id' => $this->branch_id,
            'branch' => $this->branch ? ['id' => $this->branch->id, 'branch_code' => $this->branch->branch_code, 'branch_name' => $this->branch->branch_name] : null,
            'teacher_id' => $this->teacher_id,
            'teacher' => $this->teacher ? ['id' => $this->teacher->id, 'teacher_code' => $this->teacher->teacher_code, 'full_name' => $this->teacher->full_name] : null,
            'status' => $this->status,
            // Used by the frontend to show/hide actions (the API enforces them independently)
            // (only for the user themself — including the sign-in response, where nobody is authenticated yet)
            'permissions' => $this->when(
                $request->user() === null || $request->user()->id === $this->id,
                fn () => $this->resource->permissionSlugs()
            ),
            'created_at' => $this->created_at,
        ];
    }
}
