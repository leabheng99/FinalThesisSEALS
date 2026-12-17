<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\CreateTeacherRequest;
use App\Http\Requests\Teacher\GetTeachersRequest;
use App\Http\Requests\Teacher\UpdateTeacherRequest;
use App\Http\Requests\Teacher\UpdateTeacherStatusRequest;
use App\Http\Resources\Teacher\TeacherResource;
use App\Models\Teacher;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TeacherController extends Controller
{
    public function getTeachers(GetTeachersRequest $request)
    {
        $teachers = Teacher::query()
            ->withCount(['schedules' => fn ($q) => $q->where('status', 'active')->visibleTo($request->user())])
            ->search($request->input('keyword'))
            ->when($request->input('status'), fn ($q, $status) => $q->where('status', $status))
            ->orderByDesc('id')
            ->paginate($request->input('per_page', 25), ['*'], 'page', $request->input('page', 1));

        return response([
            'teachers' => TeacherResource::collection($teachers),
            'meta' => $this->paginationMeta($teachers),
        ], 200);
    }

    /**
     * All teachers for dropdowns (not paginated).
     */
    public function getTeacherOptions()
    {
        return response([
            'teachers' => Teacher::query()->select(['id', 'teacher_code', 'full_name', 'status'])->orderBy('full_name')->get(),
        ], 200);
    }

    /**
     * Teacher profile with their weekly teaching sessions.
     */
    public function readTeacher(Request $request, int $id)
    {
        $teacher = Teacher::query()
            ->withCount(['schedules' => fn ($q) => $q->where('status', 'active')->visibleTo($request->user())])
            ->with(['schedules' => fn ($q) => $q->visibleTo($request->user())
                ->with(['course:id,course_code,course_name,status', 'classroom:id,branch_id,classroom_code,classroom_name,status', 'classroom.branch:id,branch_code,branch_name'])
                ->orderBy('start_time')])
            ->findOrFail($id);

        // The parent is already loaded: give each session its teacher without extra queries
        $teacher->schedules->each->setRelation('teacher', $teacher);

        return response([
            'teacher' => new TeacherResource($teacher),
        ], 200);
    }

    public function createTeacher(CreateTeacherRequest $request)
    {
        $teacher = DB::transaction(fn () => Teacher::create($request->validated()));

        return response([
            'message' => 'Teacher created.',
            'teacher' => new TeacherResource($teacher),
        ], 201);
    }

    public function updateTeacher(UpdateTeacherRequest $request, int $id)
    {
        $teacher = Teacher::findOrFail($id);
        DB::transaction(fn () => $teacher->update($request->validated()));

        return response([
            'message' => 'Teacher updated.',
            'teacher' => new TeacherResource($teacher),
        ], 200);
    }

    public function updateTeacherStatus(UpdateTeacherStatusRequest $request, int $id)
    {
        $teacher = Teacher::findOrFail($id);
        DB::transaction(fn () => $teacher->update(['status' => $request->input('status')]));

        return response([
            'message' => $teacher->isActive() ? 'Teacher activated.' : 'Teacher deactivated.',
            'teacher' => new TeacherResource($teacher),
        ], 200);
    }

    public function deleteTeacher(int $id)
    {
        try {
            return DB::transaction(function () use ($id) {
                $teacher = Teacher::lockForUpdate()->findOrFail($id);
                $classes = $teacher->classes()->count();
                if ($classes > 0) {
                    return response([
                        'message' => "Cannot delete this teacher because they are assigned to {$classes} class(es). Reassign those classes or deactivate the teacher.",
                    ], 409);
                }
                $count = $teacher->schedules()->count();
                if ($count > 0) {
                    return response([
                        'message' => "Cannot delete this teacher because they have {$count} teaching session(s). Remove or reassign those sessions first, or deactivate the teacher.",
                    ], 409);
                }
                $teacher->delete();

                return response(['message' => 'Teacher deleted.'], 200);
            });
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                return response(['message' => 'Cannot delete this teacher because they have teaching sessions.'], 409);
            }
            throw $e;
        }
    }
}
