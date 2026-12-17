<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\Classroom\CreateClassroomRequest;
use App\Http\Requests\Classroom\GetClassroomsRequest;
use App\Http\Requests\Classroom\UpdateClassroomRequest;
use App\Http\Requests\Classroom\UpdateClassroomStatusRequest;
use App\Http\Resources\Classroom\ClassroomResource;
use App\Models\Branch;
use App\Models\Classroom;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClassroomController extends Controller
{
    private const BRANCH_COLUMNS = 'branch:id,branch_code,branch_name,status';

    public function getClassrooms(GetClassroomsRequest $request)
    {
        $classrooms = Classroom::query()
            ->with(self::BRANCH_COLUMNS)
            ->withCount(['schedules' => fn ($q) => $q->where('status', 'active'), 'classes as open_classes_count' => fn ($q) => $q->where('status', 'open')])
            ->search($request->input('keyword'))
            ->visibleTo($request->user())
            ->when($this->branchFilter($request), fn ($q, $branchId) => $q->where('branch_id', $branchId))
            ->when($request->input('status'), fn ($q, $status) => $q->where('status', $status))
            ->orderByDesc('id')
            ->paginate($request->input('per_page', 25), ['*'], 'page', $request->input('page', 1));

        return response([
            'classrooms' => ClassroomResource::collection($classrooms),
            'meta' => $this->paginationMeta($classrooms),
        ], 200);
    }

    /**
     * All classrooms with their branch, for dropdowns (not paginated).
     */
    public function getClassroomOptions(Request $request)
    {
        $classrooms = Classroom::query()
            ->with(self::BRANCH_COLUMNS)
            ->visibleTo($request->user())
            ->select(['id', 'branch_id', 'classroom_code', 'classroom_name', 'capacity', 'status'])
            ->orderBy('branch_id')
            ->orderBy('classroom_code')
            ->get()
            ->map(fn (Classroom $c) => [
                'id' => $c->id,
                'classroom_code' => $c->classroom_code,
                'classroom_name' => $c->classroom_name,
                'capacity' => $c->capacity,
                'status' => $c->status,
                'can_host_sessions' => $c->canHostSessions(),
                'branch' => $c->branch ? [
                    'id' => $c->branch->id,
                    'branch_code' => $c->branch->branch_code,
                    'branch_name' => $c->branch->branch_name,
                    'status' => $c->branch->status,
                ] : null,
            ]);

        return response([
            'classrooms' => $classrooms,
        ], 200);
    }

    /**
     * Classroom details including its teaching sessions (course, teacher, days and time).
     */
    public function readClassroom(Request $request, int $id)
    {
        $classroom = Classroom::query()
            ->with([
                self::BRANCH_COLUMNS,
                'schedules' => fn ($q) => $q
                    ->with(['course:id,course_code,course_name,status', 'teacher:id,teacher_code,full_name,phone,status'])
                    ->orderBy('start_time'),
            ])
            ->withCount(['schedules' => fn ($q) => $q->where('status', 'active')])
            ->visibleTo($request->user())
            ->findOrFail($id);

        // The parent classroom is already loaded: attach it to each session without extra queries
        $classroom->schedules->each->setRelation('classroom', $classroom);
        $classroom->setAttribute('current_occupancy', $classroom->currentOccupancy());
        $classroom->setRelation('classes', $classroom->classes()
            ->with(['course:id,course_code,course_name', 'teacher:id,full_name', 'term:id,term_name'])
            ->withEnrolledCount()
            ->whereIn('status', ['open', 'closed'])
            ->orderBy('start_time')
            ->get());

        return response([
            'classroom' => new ClassroomResource($classroom),
        ], 200);
    }

    public function createClassroom(CreateClassroomRequest $request)
    {
        $this->authorizeBranch($request, (int) $request->input('branch_id'));
        $classroom = $this->guardDuplicate(fn () => DB::transaction(function () use ($request) {
            $this->assertBranchCanReceiveClassrooms((int) $request->input('branch_id'));
            return Classroom::create($request->validated());
        }));

        return response([
            'message' => 'Classroom created.',
            'classroom' => new ClassroomResource($classroom->load(self::BRANCH_COLUMNS)),
        ], 201);
    }

    public function updateClassroom(UpdateClassroomRequest $request, int $id)
    {
        $classroom = Classroom::findOrFail($id);
        $this->authorizeBranch($request, $classroom->branch_id);
        $this->authorizeBranch($request, (int) $request->input('branch_id'));

        $this->guardDuplicate(fn () => DB::transaction(function () use ($request, $classroom) {
            // Capacity can never go below the students currently using the room
            $occupancy = $classroom->currentOccupancy();
            if ((int) $request->input('capacity') < $occupancy) {
                throw ValidationException::withMessages([
                    'capacity' => "The capacity cannot be lower than the current occupancy ({$occupancy} students in an open class).",
                ]);
            }
            // Classes in this room are tied to its branch
            if ((int) $request->input('branch_id') !== $classroom->branch_id && $classroom->classes()->exists()) {
                throw ValidationException::withMessages([
                    'branch_id' => 'This classroom cannot move to another branch because classes are assigned to it.',
                ]);
            }
            // Moving a classroom into another branch counts as that branch receiving a new classroom
            $targetBranchId = (int) $request->input('branch_id');
            if ($targetBranchId !== $classroom->branch_id) {
                $this->assertBranchCanReceiveClassrooms($targetBranchId);
            }
            $classroom->update($request->validated());
        }));

        return response([
            'message' => 'Classroom updated.',
            'classroom' => new ClassroomResource($classroom->load(self::BRANCH_COLUMNS)),
        ], 200);
    }

    public function updateClassroomStatus(UpdateClassroomStatusRequest $request, int $id)
    {
        $classroom = Classroom::findOrFail($id);
        $this->authorizeBranch($request, $classroom->branch_id);
        DB::transaction(fn () => $classroom->update(['status' => $request->input('status')]));

        return response([
            'message' => 'Classroom status updated.',
            'classroom' => new ClassroomResource($classroom->load(self::BRANCH_COLUMNS)),
        ], 200);
    }

    public function deleteClassroom(Request $request, int $id)
    {
        try {
            return DB::transaction(function () use ($request, $id) {
                $classroom = Classroom::lockForUpdate()->findOrFail($id);
                $this->authorizeBranch($request, $classroom->branch_id);
                $classes = $classroom->classes()->count();
                if ($classes > 0) {
                    return response([
                        'message' => "Cannot delete this classroom because {$classes} class(es) use it. Move those classes or set the classroom to Inactive.",
                    ], 409);
                }
                $count = $classroom->schedules()->count();
                if ($count > 0) {
                    return response([
                        'message' => "Cannot delete this classroom because it has {$count} teaching session(s). Remove or move those sessions first.",
                    ], 409);
                }
                $classroom->delete();

                return response(['message' => 'Classroom deleted.'], 200);
            });
        } catch (QueryException $e) {
            // FK RESTRICT safety net
            if ($e->getCode() === '23000') {
                return response(['message' => 'Cannot delete this classroom because it has teaching sessions.'], 409);
            }
            throw $e;
        }
    }

    /**
     * Lock the branch row (prevents concurrent deactivation/deletion) and require it to be active.
     */
    private function assertBranchCanReceiveClassrooms(int $branchId): void
    {
        $branch = Branch::lockForUpdate()->findOrFail($branchId);
        if (!$branch->isActive()) {
            throw ValidationException::withMessages([
                'branch_id' => 'The selected branch is inactive and cannot receive new classrooms.',
            ]);
        }
    }

    /**
     * Convert a unique-index race (two requests with the same code at once) into a 422.
     */
    private function guardDuplicate(callable $callback)
    {
        try {
            return $callback();
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                throw ValidationException::withMessages([
                    'classroom_code' => 'This classroom code already exists in the selected branch.',
                ]);
            }
            throw $e;
        }
    }
}
