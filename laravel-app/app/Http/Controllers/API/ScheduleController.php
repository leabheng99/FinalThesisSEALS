<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\Schedule\CreateScheduleRequest;
use App\Http\Requests\Schedule\GetSchedulesRequest;
use App\Http\Requests\Schedule\GetTimetableRequest;
use App\Http\Requests\Schedule\UpdateScheduleRequest;
use App\Http\Requests\Schedule\UpdateScheduleStatusRequest;
use App\Http\Resources\Schedule\ScheduleResource;
use App\Models\Classroom;
use App\Models\Schedule;
use App\Services\ScheduleService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ScheduleController extends Controller
{
    private const RELATIONS = [
        'course:id,course_code,course_name,status',
        'teacher:id,teacher_code,full_name,phone,status',
        'classroom:id,branch_id,classroom_code,classroom_name,status',
        'classroom.branch:id,branch_code,branch_name',
    ];

    public function __construct(private ScheduleService $service)
    {
    }

    /**
     * Shared filters: course, teacher, classroom, branch, weekday, status, keyword.
     */
    private function filtered(Request $request): Builder
    {
        $keyword = $request->input('keyword');

        return Schedule::query()
            ->with(self::RELATIONS)
            ->when($request->input('course_id'), fn ($q, $v) => $q->where('course_id', $v))
            ->when($request->input('teacher_id'), fn ($q, $v) => $q->where('teacher_id', $v))
            ->when($request->input('classroom_id'), fn ($q, $v) => $q->where('classroom_id', $v))
            ->visibleTo($request->user())
            ->when($this->branchFilter($request), fn ($q, $v) => $q->whereHas('classroom', fn ($c) => $c->where('branch_id', $v)))
            ->when($request->input('day'), fn ($q, $v) => $q->onDay((int) $v))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($keyword, fn ($q) => $q->where(function ($q) use ($keyword) {
                $q->whereHas('teacher', fn ($t) => $t->where('full_name', 'like', "%{$keyword}%")->orWhere('teacher_code', 'like', "%{$keyword}%"))
                    ->orWhereHas('course', fn ($c) => $c->where('course_name', 'like', "%{$keyword}%")->orWhere('course_code', 'like', "%{$keyword}%"))
                    ->orWhereHas('classroom', fn ($c) => $c->where('classroom_code', 'like', "%{$keyword}%")->orWhere('classroom_name', 'like', "%{$keyword}%"));
            }));
    }

    public function getSchedules(GetSchedulesRequest $request)
    {
        $schedules = $this->filtered($request)
            ->orderBy('start_time')
            ->orderBy('id')
            ->paginate($request->input('per_page', 25), ['*'], 'page', $request->input('page', 1));

        return response([
            'schedules' => ScheduleResource::collection($schedules),
            'meta' => $this->paginationMeta($schedules),
        ], 200);
    }

    /**
     * All ACTIVE sessions matching the filters (not paginated) for the weekly timetable view.
     */
    public function getTimetable(GetTimetableRequest $request)
    {
        $schedules = $this->filtered($request)
            ->active()
            ->orderBy('start_time')
            ->limit(1000)
            ->get();

        return response([
            'schedules' => ScheduleResource::collection($schedules),
        ], 200);
    }

    public function readSchedule(Request $request, int $id)
    {
        return response([
            'schedule' => new ScheduleResource(Schedule::with(self::RELATIONS)->visibleTo($request->user())->findOrFail($id)),
        ], 200);
    }

    public function createSchedule(CreateScheduleRequest $request)
    {
        $this->authorizeClassroom($request, (int) $request->input("classroom_id"));
        $schedule = $this->service->save($request->validated());

        return response([
            'message' => 'Teaching session created.',
            'schedule' => new ScheduleResource($schedule->load(self::RELATIONS)),
        ], 201);
    }

    public function updateSchedule(UpdateScheduleRequest $request, int $id)
    {
        $existing = Schedule::findOrFail($id);
        $this->authorizeClassroom($request, $existing->classroom_id);
        $this->authorizeClassroom($request, (int) $request->input("classroom_id"));
        $schedule = $this->service->save($request->validated(), $existing);

        return response([
            'message' => 'Teaching session updated.',
            'schedule' => new ScheduleResource($schedule->load(self::RELATIONS)),
        ], 200);
    }

    public function updateScheduleStatus(UpdateScheduleStatusRequest $request, int $id)
    {
        $existing = Schedule::findOrFail($id);
        $this->authorizeClassroom($request, $existing->classroom_id);
        $schedule = $this->service->changeStatus($existing, $request->input('status'));

        return response([
            'message' => $schedule->status === 'active' ? 'Teaching session activated.' : 'Teaching session deactivated.',
            'schedule' => new ScheduleResource($schedule->load(self::RELATIONS)),
        ], 200);
    }

    public function deleteSchedule(Request $request, int $id)
    {
        $schedule = Schedule::findOrFail($id);
        $this->authorizeClassroom($request, $schedule->classroom_id);
        DB::transaction(fn () => $schedule->delete());

        return response([
            'message' => 'Teaching session deleted.',
        ], 200);
    }

    /**
     * Branch-limited users may only schedule rooms of their own branch.
     */
    private function authorizeClassroom(Request $request, int $classroomId): void
    {
        $this->authorizeBranch($request, Classroom::whereKey($classroomId)->value('branch_id'));
    }
}
