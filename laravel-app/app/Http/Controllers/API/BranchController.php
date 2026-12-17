<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\Branch\CreateBranchRequest;
use App\Http\Requests\Branch\GetBranchesRequest;
use App\Http\Requests\Branch\UpdateBranchRequest;
use App\Http\Requests\Branch\UpdateBranchStatusRequest;
use App\Http\Resources\Branch\BranchResource;
use App\Models\Branch;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BranchController extends Controller
{
    public function getBranches(GetBranchesRequest $request)
    {
        $branches = Branch::query()
            ->withClassroomStats()
            ->visibleTo($request->user())
            ->search($request->input('keyword'))
            ->when($request->input('status'), fn ($q, $status) => $q->where('status', $status))
            ->orderByDesc('id')
            ->paginate($request->input('per_page', 25), ['*'], 'page', $request->input('page', 1));

        return response([
            'branches' => BranchResource::collection($branches),
            'meta' => $this->paginationMeta($branches),
        ], 200);
    }

    /**
     * All branches (id, code, name, status) for dropdowns — not paginated.
     */
    public function getBranchOptions(Request $request)
    {
        $branches = Branch::query()
            ->visibleTo($request->user())
            ->select(['id', 'branch_code', 'branch_name', 'status'])
            ->orderBy('branch_name')
            ->get();

        return response([
            'branches' => $branches,
        ], 200);
    }

    public function readBranch(Request $request, int $id)
    {
        $branch = Branch::query()
            ->withClassroomStats()
            ->with(['classrooms' => fn ($q) => $q->orderBy('classroom_code')])
            ->visibleTo($request->user())
            ->findOrFail($id);

        // Attach the already-loaded parent so classroom availability needs no extra queries
        $branch->classrooms->each->setRelation('branch', $branch);

        return response([
            'branch' => new BranchResource($branch),
        ], 200);
    }

    public function createBranch(CreateBranchRequest $request)
    {
        $branch = DB::transaction(fn () => Branch::create($request->validated()));

        return response([
            'message' => 'Branch created.',
            'branch' => new BranchResource($this->freshWithStats($branch)),
        ], 201);
    }

    public function updateBranch(UpdateBranchRequest $request, int $id)
    {
        $branch = Branch::findOrFail($id);
        DB::transaction(fn () => $branch->update($request->validated()));

        return response([
            'message' => 'Branch updated.',
            'branch' => new BranchResource($this->freshWithStats($branch)),
        ], 200);
    }

    public function updateBranchStatus(UpdateBranchStatusRequest $request, int $id)
    {
        $branch = Branch::findOrFail($id);
        DB::transaction(fn () => $branch->update(['status' => $request->input('status')]));

        return response([
            'message' => $branch->isActive() ? 'Branch activated.' : 'Branch deactivated.',
            'branch' => new BranchResource($this->freshWithStats($branch)),
        ], 200);
    }

    public function deleteBranch(int $id)
    {
        try {
            return DB::transaction(function () use ($id) {
                // Lock the branch row so no classroom can be attached while we check
                $branch = Branch::lockForUpdate()->findOrFail($id);

                $count = $branch->classrooms()->count();
                if ($count > 0) {
                    return response([
                        'message' => "Cannot delete this branch because it still has {$count} classroom(s). Delete or move them first.",
                    ], 409);
                }
                foreach (['students' => 'student(s)', 'classes' => 'class(es)', 'users' => 'user account(s)'] as $relation => $label) {
                    $n = $branch->{$relation}()->count();
                    if ($n > 0) {
                        return response([
                            'message' => "Cannot delete this branch because it still has {$n} {$label}. Deactivate the branch instead.",
                        ], 409);
                    }
                }

                $branch->delete();

                return response([
                    'message' => 'Branch deleted.',
                ], 200);
            });
        } catch (QueryException $e) {
            // 23000 = integrity constraint violation: the FK RESTRICT safety net
            if ($e->getCode() === '23000') {
                return response([
                    'message' => 'Cannot delete this branch because it still has classrooms.',
                ], 409);
            }
            throw $e;
        }
    }

    private function freshWithStats(Branch $branch): Branch
    {
        return Branch::query()->withClassroomStats()->findOrFail($branch->id);
    }
}
