<?php

namespace App\Services;

use App\Models\Classroom;
use App\Models\Course;
use App\Models\Schedule;
use App\Models\Teacher;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Business rules for teaching sessions:
 *  - course and teacher must be active
 *  - classroom must be usable (available/occupied) and its branch active
 *  - no classroom double-booking and no teacher double-booking
 *    (same weekday + overlapping time, active sessions only)
 */
class ScheduleService
{
    /**
     * Create or update a session inside a transaction, with the classroom and teacher rows
     * locked so two concurrent requests cannot book the same slot.
     */
    public function save(array $data, ?Schedule $schedule = null): Schedule
    {
        $data = $this->normalise($data);

        return DB::transaction(function () use ($data, $schedule) {
            $classroom = Classroom::with('branch')->lockForUpdate()->findOrFail($data['classroom_id']);
            $teacher = Teacher::lockForUpdate()->findOrFail($data['teacher_id']);
            $course = Course::findOrFail($data['course_id']);

            if (($data['status'] ?? 'active') === 'active') {
                $this->assertResourcesUsable($course, $teacher, $classroom, $schedule);
                $this->assertNoConflicts($data, $schedule?->id);
            }

            $schedule ??= new Schedule();
            $schedule->fill($data)->save();

            return $schedule;
        });
    }

    /**
     * Re-activating a session must pass the same checks as creating it.
     */
    public function changeStatus(Schedule $schedule, string $status): Schedule
    {
        $data = [
            'course_id' => $schedule->course_id,
            'teacher_id' => $schedule->teacher_id,
            'classroom_id' => $schedule->classroom_id,
            'days' => $schedule->days,
            'start_time' => Schedule::hm($schedule->start_time),
            'end_time' => Schedule::hm($schedule->end_time),
            'status' => $status,
        ];

        return $this->save($data, $schedule);
    }

    private function assertResourcesUsable(Course $course, Teacher $teacher, Classroom $classroom, ?Schedule $existing): void
    {
        $errors = [];

        // Keeping an unchanged reference on an existing session is allowed even if it became inactive
        $unchanged = fn (string $key, int $id) => $existing && $existing->status === 'active' && $existing->{$key} === $id;

        if (!$course->isActive() && !$unchanged('course_id', $course->id)) {
            $errors['course_id'] = 'The selected course is inactive.';
        }
        if (!$teacher->isActive() && !$unchanged('teacher_id', $teacher->id)) {
            $errors['teacher_id'] = 'The selected teacher is inactive.';
        }
        if (!$classroom->canHostSessions() && !$unchanged('classroom_id', $classroom->id)) {
            $errors['classroom_id'] = $classroom->branch?->isActive()
                ? "Classroom {$classroom->classroom_code} is {$classroom->status} and cannot be scheduled."
                : "The branch of classroom {$classroom->classroom_code} is inactive.";
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function assertNoConflicts(array $data, ?int $ignoreId): void
    {
        $errors = [];

        $roomClash = $this->findConflicts($data, 'classroom_id', $ignoreId)->first();
        if ($roomClash) {
            $errors['classroom_id'] = "This classroom is already booked: {$this->describe($roomClash)}.";
        }

        $teacherClash = $this->findConflicts($data, 'teacher_id', $ignoreId)->first();
        if ($teacherClash) {
            $errors['teacher_id'] = "This teacher is already teaching at that time: {$this->describe($teacherClash)}.";
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * Active sessions using the same classroom/teacher that share a weekday and overlap in time.
     */
    public function findConflicts(array $data, string $column, ?int $ignoreId = null): Collection
    {
        $data = $this->normalise($data);
        $days = $data['days'];

        return Schedule::query()
            ->with(['course:id,course_name', 'teacher:id,full_name', 'classroom:id,classroom_code'])
            ->active()
            ->where($column, $data[$column])
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->overlappingTime($data['start_time'], $data['end_time'])
            ->get()
            ->filter(fn (Schedule $s) => count(array_intersect($days, $s->days)) > 0)
            ->values();
    }

    /**
     * Times as "HH:MM:00" (so string comparison in SQLite matches MySQL TIME comparison)
     * and days as sorted unique integers.
     */
    private function normalise(array $data): array
    {
        foreach (['start_time', 'end_time'] as $key) {
            if (isset($data[$key])) {
                $data[$key] = Schedule::hm($data[$key]) . ':00';
            }
        }
        if (isset($data['days'])) {
            $days = array_values(array_unique(array_map('intval', (array) $data['days'])));
            sort($days);
            $data['days'] = $days;
        }
        return $data;
    }

    private function describe(Schedule $s): string
    {
        return sprintf(
            '%s %s–%s, %s with %s in %s',
            Schedule::daysLabel($s->days),
            Schedule::hm($s->start_time),
            Schedule::hm($s->end_time),
            $s->course->course_name,
            $s->teacher->full_name,
            $s->classroom->classroom_code
        );
    }
}
