<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\CreateUserRequest;
use App\Http\Requests\User\GetUsersRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Requests\User\UpdateUserStatusRequest;
use App\Http\Resources\User\UserResource;
use App\Models\Role;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function getUsers(GetUsersRequest $request)
    {
        $users = User::query()
            ->with(['role', 'branch:id,branch_code,branch_name', 'teacher:id,teacher_code,full_name'])
            ->search($request->input('keyword'))
            ->when($request->input('role_id'), fn ($q, $v) => $q->where('role_id', $v))
            ->when($this->branchFilter($request), fn ($q, $v) => $q->where('branch_id', $v))
            ->when($request->input('status'), fn ($q, $status) => $q->where('status', $status))
            ->orderByDesc('id')
            ->paginate($request->input('per_page', 25), ['*'], 'page', $request->input('page', 1));

        return response([
            'users' => UserResource::collection($users),
            'meta' => $this->paginationMeta($users),
        ], 200);
    }

    public function readUser(Request $request, int $id)
    {
        return response([
            'user' => new UserResource($this->findManagedUser($request, $id)),
        ], 200);
    }

    public function createUser(CreateUserRequest $request)
    {
        $data = $this->assignmentRules($request->validated(), $request->user());

        $user = DB::transaction(function () use ($data) {
            $user = new User($data);
            $user->save();
            return $user;
        });

        return response([
            'message' => 'User created.',
            'user' => new UserResource($user),
        ], 201);
    }

    public function updateUser(UpdateUserRequest $request, int $id)
    {
        $user = $this->findManagedUser($request, $id);
        $isSelf = $request->user()->id === $user->id;
        if ($user->isDirector() && !$request->user()->isDirector()) {
            abort(403, 'Only the Director can change the Director account.');
        }
        $data = $this->assignmentRules($request->validated(), $request->user());

        // An administrator cannot lock themself out
        $directorRole = Role::where('slug', Permissions::DIRECTOR)->value('id');
        if ($isSelf && $user->isDirector() && ((int) $data['role_id'] !== $directorRole || $data['status'] !== 'ENABLED')) {
            return $this->selfLockoutResponse();
        }

        DB::transaction(function () use ($request, $user, $data) {
            $user->fill(collect($data)->except('password')->all());
            if ($request->filled('password')) {
                $user->password = $request->input('password');
            }
            $passwordChanged = $user->isDirty('password');
            $disabled = $user->isDirty('status') && $user->status === 'DISABLED';
            $user->save();

            // Revoke sessions when credentials change or the account is disabled
            if ($passwordChanged || $disabled) {
                $user->tokens()->delete();
            }
        });

        return response([
            'message' => 'User updated.',
            'user' => new UserResource($user->fresh()),
        ], 200);
    }

    public function updateUserStatus(UpdateUserStatusRequest $request, int $id)
    {
        $user = $this->findManagedUser($request, $id);

        if ($request->user()->id === $user->id) {
            return $this->selfLockoutResponse();
        }
        if ($user->isDirector() && !$request->user()->isDirector()) {
            abort(403, 'Only the Director can change the Director account.');
        }

        DB::transaction(function () use ($request, $user) {
            $user->status = $request->input('status');
            $user->save();
            if ($user->status === 'DISABLED') {
                $user->tokens()->delete();
            }
        });

        return response([
            'message' => $user->status === 'ENABLED' ? 'User enabled.' : 'User disabled.',
            'user' => new UserResource($user),
        ], 200);
    }

    public function deleteUser(Request $request, int $id)
    {
        $user = $this->findManagedUser($request, $id);

        if ($request->user()->id === $user->id) {
            return response([
                'message' => 'You cannot delete your own account.',
            ], 422);
        }
        if ($user->isDirector() && !$request->user()->isDirector()) {
            abort(403, 'Only the Director can delete the Director account.');
        }

        try {
            DB::transaction(function () use ($user) {
                $user->tokens()->delete();
                $user->delete();
            });
        } catch (QueryException $e) {
            // RESTRICT: users who received payments or issued invoices are part of the financial record
            if ($e->getCode() === '23000') {
                return response([
                    'message' => 'This user has received payments or issued invoices and cannot be deleted. Disable the account instead.',
                ], 409);
            }
            throw $e;
        }

        return response([
            'message' => 'User deleted.',
        ], 200);
    }

    /**
     * Every account except the Director must have a branch (and a non-Director may only assign
     * their own branch); Teacher accounts must be linked to a teacher;
     * the Director is never limited to a branch.
     */
    private function assignmentRules(array $data, User $actor): array
    {
        $role = Role::findOrFail($data['role_id']);
        $errors = [];

        if ($role->isDirector() && !$actor->isDirector()) {
            abort(403, 'Only the Director can grant the Director role.');
        }

        if (!empty($data['branch_id']) && !$actor->canAccessBranch($data['branch_id'])) {
            abort(403, 'You can only assign users to your own branch.');
        }
        if ($role->requiresBranch() && empty($data['branch_id'])) {
            $errors['branch_id'] = 'Every role except the Director must be assigned to a branch.';
        }
        if (in_array($role->slug, Permissions::TEACHER_REQUIRED_ROLES, true) && empty($data['teacher_id'])) {
            $errors['teacher_id'] = 'A Teacher account must be linked to a teacher record.';
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        if ($role->isDirector()) {
            $data['branch_id'] = null;
        }
        if (!in_array($role->slug, Permissions::TEACHER_REQUIRED_ROLES, true)) {
            $data['teacher_id'] = null;
        }

        return $data;
    }

    /**
     * A user account the actor may manage: branch-limited actors only reach accounts of their own
     * branch (404 otherwise, so ids of other branches are not revealed).
     */
    private function findManagedUser(Request $request, int $id): User
    {
        return User::query()
            ->when($request->user()->branchScope() !== null, fn ($q) => $q->where('branch_id', $request->user()->branchScope()))
            ->findOrFail($id);
    }

    private function selfLockoutResponse()
    {
        return response([
            'message' => 'You cannot disable your own account or remove your own Director role.',
            'errors' => [
                'status' => ['You cannot disable your own account or remove your own Director role.'],
            ],
        ], 422);
    }
}
