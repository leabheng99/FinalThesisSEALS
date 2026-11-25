<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\Role\UpdateRolePermissionsRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

class RoleController extends Controller
{
    /**
     * Roles with their permission slugs, and the permission catalogue grouped for the matrix screen.
     */
    public function getRoles()
    {
        $roles = Role::query()->with('permissions:id,slug')->withCount('users')->orderBy('id')->get();

        return response([
            'roles' => $roles->map(fn (Role $r) => [
                'id' => $r->id,
                'slug' => $r->slug,
                'name' => $r->name,
                'description' => $r->description,
                'users_count' => $r->users_count,
                'is_super_admin' => $r->isSuperAdmin(),
                'permissions' => $r->isSuperAdmin() ? Permission::pluck('slug') : $r->permissions->pluck('slug'),
            ]),
            'permissions' => Permission::query()->orderBy('id')->get(['slug', 'group_name', 'name']),
        ], 200);
    }

    public function updateRolePermissions(UpdateRolePermissionsRequest $request, int $id)
    {
        $role = Role::findOrFail($id);
        if ($role->isSuperAdmin()) {
            return response(['message' => 'The Super Admin role always has every permission.'], 422);
        }

        DB::transaction(function () use ($role, $request) {
            $before = $role->permissions()->pluck('slug')->all();
            $ids = Permission::whereIn('slug', $request->input('permissions'))->pluck('id');
            $role->permissions()->sync($ids);
            AuditLogger::log('permissions_changed', $role, "Permissions of role {$role->name} changed", ['permissions' => $before], ['permissions' => $request->input('permissions')]);
        });

        return response(['message' => "Permissions of {$role->name} updated."], 200);
    }
}
