<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\Course\CreateCourseRequest;
use App\Http\Requests\Course\GetCoursesRequest;
use App\Http\Requests\Course\SaveCourseLevelRequest;
use App\Http\Requests\Course\UpdateCourseRequest;
use App\Http\Requests\Course\UpdateCourseStatusRequest;
use App\Http\Resources\Course\CourseLevelResource;
use App\Http\Resources\Course\CourseResource;
use App\Models\Course;
use App\Models\CourseLevel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class CourseController extends Controller
{
    /**
     * Course query with its number of sessions, classes, levels and distinct teachers (computed in SQL).
     */
    private function withStats(): Builder
    {
        return Course::query()->withCount([
            'schedules',
            'classes',
            'levels',
            'schedules as teachers_count' => fn ($q) => $q->select(DB::raw('COUNT(DISTINCT teacher_id)')),
        ]);
    }

    public function getCourses(GetCoursesRequest $request)
    {
        $courses = $this->withStats()
            ->search($request->input('keyword'))
            ->when($request->input('status'), fn ($q, $status) => $q->where('status', $status))
            ->orderBy('course_name')
            ->paginate($request->input('per_page', 25), ['*'], 'page', $request->input('page', 1));

        return response([
            'courses' => CourseResource::collection($courses),
            'meta' => $this->paginationMeta($courses),
        ], 200);
    }

    /**
     * All courses with their levels for dropdowns (not paginated).
     */
    public function getCourseOptions()
    {
        $courses = Course::query()
            ->with('levels:id,course_id,level_name,sort_order,fee,duration_months,status')
            ->orderBy('course_name')
            ->get(['id', 'course_code', 'course_name', 'category', 'fee', 'duration_months', 'status']);

        return response(['courses' => CourseResource::collection($courses)], 200);
    }

    public function readCourse(int $id)
    {
        return response([
            'course' => new CourseResource($this->withStats()->with('levels')->findOrFail($id)),
        ], 200);
    }

    public function createCourse(CreateCourseRequest $request)
    {
        $course = DB::transaction(fn () => Course::create($this->withDefaults($request->validated())));

        return response([
            'message' => 'Course created.',
            'course' => new CourseResource($this->withStats()->findOrFail($course->id)),
        ], 201);
    }

    public function updateCourse(UpdateCourseRequest $request, int $id)
    {
        $course = Course::findOrFail($id);
        DB::transaction(fn () => $course->update($this->withDefaults($request->validated())));

        return response([
            'message' => 'Course updated.',
            'course' => new CourseResource($this->withStats()->findOrFail($id)),
        ], 200);
    }

    public function updateCourseStatus(UpdateCourseStatusRequest $request, int $id)
    {
        $course = Course::findOrFail($id);
        DB::transaction(fn () => $course->update(['status' => $request->input('status')]));

        return response([
            'message' => $course->isActive() ? 'Course activated.' : 'Course deactivated.',
            'course' => new CourseResource($this->withStats()->findOrFail($id)),
        ], 200);
    }

    public function deleteCourse(int $id)
    {
        try {
            return DB::transaction(function () use ($id) {
                $course = Course::lockForUpdate()->findOrFail($id);
                $classes = $course->classes()->count();
                if ($classes > 0) {
                    return response([
                        'message' => "Cannot delete this course because it has {$classes} class(es). Deactivate the course instead.",
                    ], 409);
                }
                $count = $course->schedules()->count();
                if ($count > 0) {
                    return response([
                        'message' => "Cannot delete this course because it is used by {$count} teaching session(s). Remove those sessions first or deactivate the course.",
                    ], 409);
                }
                $course->delete();

                return response(['message' => 'Course deleted.'], 200);
            });
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                return response(['message' => 'Cannot delete this course because it is still in use.'], 409);
            }
            throw $e;
        }
    }

    /* ---------------------------------------------------------------- Levels */

    public function getLevels(int $courseId)
    {
        $course = Course::findOrFail($courseId);

        return response([
            'levels' => CourseLevelResource::collection($course->levels()->withCount('classes')->get()),
        ], 200);
    }

    public function createLevel(SaveCourseLevelRequest $request, int $courseId)
    {
        $course = Course::findOrFail($courseId);
        $level = DB::transaction(fn () => $course->levels()->create([...$request->validated(), 'sort_order' => $request->input('sort_order', 0)]));

        return response(['message' => 'Level created.', 'level' => new CourseLevelResource($level)], 201);
    }

    public function updateLevel(SaveCourseLevelRequest $request, int $courseId, int $levelId)
    {
        $level = CourseLevel::where('course_id', $courseId)->findOrFail($levelId);
        DB::transaction(fn () => $level->update([...$request->validated(), 'sort_order' => $request->input('sort_order', 0)]));

        return response(['message' => 'Level updated.', 'level' => new CourseLevelResource($level)], 200);
    }

    public function deleteLevel(int $courseId, int $levelId)
    {
        return DB::transaction(function () use ($courseId, $levelId) {
            $level = CourseLevel::where('course_id', $courseId)->lockForUpdate()->findOrFail($levelId);
            $count = $level->classes()->count();
            if ($count > 0) {
                return response(['message' => "Cannot delete this level because {$count} class(es) use it. Deactivate it instead."], 409);
            }
            $level->delete();

            return response(['message' => 'Level deleted.'], 200);
        });
    }

    private function withDefaults(array $data): array
    {
        $data['category'] ??= 'other';
        $data['fee'] ??= 0;
        return $data;
    }
}
