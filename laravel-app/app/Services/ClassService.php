<?php

namespace App\Services;

use App\Models\AcademicTerm;
use App\Models\Branch;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\CourseLevel;
use App\Models\SchoolClass;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Business rules for classes:
 *  - branch (in the user's scope) and course must be active; the level must belong to the course
 *  - class dates must lie within the academic term
 *  - the classroom must belong to the SAME branch, be usable, and hold at least `capacity` students
 *  - capacity can never drop below the number of students already enrolled
 *  - branch / course cannot change once students are enrolled (it would rewrite their history)
 *  - an open class cannot double-book its classroom or teacher (same weekday, overlapping time and dates)
 */
class ClassService
{
    public function save(array $data, User $user, ?SchoolClass $class = null): SchoolClass
    {
        foreach (['start_time', 'end_time'] as $key) {
            if (!empty($data[$key])) {
                $data[$key] = substr($data[$key], 0, 5) . ':00';
            }
        }
        if (empty($data['days'])) {
            $data['days'] = null;
        }

        return DB::transaction(function () use ($data, $user, $class) {
            $class?->refresh();
            $errors = [];
            $changed = fn (string $key) => !$class || (string) $class->{$key} !== (string) ($data[$key] ?? '');

            // Branch
            if (!$user->canAccessBranch((int) $data['branch_id'])) {
                $errors['branch_id'] = 'You can only manage classes of your own branch.';
            }
            $branch = Branch::lockForUpdate()->findOrFail($data['branch_id']);
            if (!$branch->isActive() && $changed('branch_id')) {
                $errors['branch_id'] = 'The selected branch is inactive.';
            }

            // Course and level
            $course = Course::findOrFail($data['course_id']);
            if (!$course->isActive() && $changed('course_id')) {
                $errors['course_id'] = 'The selected course is inactive.';
            }
            if (!empty($data['course_level_id'])) {
                $level = CourseLevel::find($data['course_level_id']);
                if (!$level || $level->course_id !== $course->id) {
                    $errors['course_level_id'] = 'The selected level does not belong to the selected course.';
                } elseif (!$level->isActive() && $changed('course_level_id')) {
                    $errors['course_level_id'] = 'The selected level is inactive.';
                }
            }

            // Term and dates
            $term = AcademicTerm::findOrFail($data['academic_term_id']);
            if (!$term->isActive() && $changed('academic_term_id')) {
                $errors['academic_term_id'] = 'The selected academic term is inactive.';
            }
            if ($data['start_date'] < $term->start_date->toDateString() || $data['end_date'] > $term->end_date->toDateString()) {
                $errors['start_date'] = sprintf(
                    'Class dates must be within the academic term (%s to %s).',
                    $term->start_date->toDateString(),
                    $term->end_date->toDateString()
                );
            }

            // Classroom: same branch, usable, big enough
            if (!empty($data['classroom_id'])) {
                $classroom = Classroom::with('branch')->lockForUpdate()->findOrFail($data['classroom_id']);
                if ($classroom->branch_id !== $branch->id) {
                    $errors['classroom_id'] = "Classroom {$classroom->classroom_code} belongs to another branch.";
                } elseif (!$classroom->canHostSessions() && $changed('classroom_id')) {
                    $errors['classroom_id'] = "Classroom {$classroom->classroom_code} is {$classroom->status} and cannot be used.";
                } elseif (($changed('capacity') || $changed('classroom_id')) && (int) $data['capacity'] > $classroom->capacity) {
                    $errors['capacity'] = "The capacity cannot exceed the classroom capacity ({$classroom->capacity} seats).";
                }
            }

            // Teacher
            if (!empty($data['teacher_id'])) {
                $teacher = Teacher::findOrFail($data['teacher_id']);
                if (!$teacher->isActive() && $changed('teacher_id')) {
                    $errors['teacher_id'] = 'The selected teacher is inactive.';
                }
            }

            // Existing class with students
            if ($class) {
                $enrolled = $class->activeEnrollmentCount();
                if ((int) $data['capacity'] < $enrolled) {
                    $errors['capacity'] = "The capacity cannot be lower than the {$enrolled} student(s) already enrolled.";
                }
                if ($class->enrollments()->exists()) {
                    if ($class->branch_id !== (int) $data['branch_id']) {
                        $errors['branch_id'] = 'The branch cannot be changed because students are already enrolled in this class.';
                    }
                    if ($class->course_id !== (int) $data['course_id']) {
                        $errors['course_id'] = 'The course cannot be changed because students are already enrolled in this class.';
                    }
                }
            }

            if (!$errors && ($data['status'] ?? 'open') === 'open') {
                $errors = $this->conflicts($data, $class?->id);
            }

            if ($errors) {
                throw ValidationException::withMessages($errors);
            }

            $class ??= new SchoolClass();
            $class->fill($data)->save();

            return $class;
        });
    }

    /**
     * Another OPEN class using the same classroom or teacher, overlapping in dates, weekdays and time.
     *
     * @return array<string, string>
     */
    private function conflicts(array $data, ?int $ignoreId): array
    {
        if (empty($data['days']) || empty($data['start_time']) || empty($data['end_time'])) {
            return [];
        }
        $errors = [];
        foreach (['classroom_id' => 'This classroom is already used by class', 'teacher_id' => 'This teacher already teaches class'] as $column => $message) {
            if (empty($data[$column])) {
                continue;
            }
            $clash = SchoolClass::query()
                ->where($column, $data[$column])
                ->where('status', 'open')
                ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
                ->where('start_date', '<=', $data['end_date'])
                ->where('end_date', '>=', $data['start_date'])
                ->where('start_time', '<', $data['end_time'])
                ->where('end_time', '>', $data['start_time'])
                ->whereNotNull('days')
                ->get()
                ->first(fn (SchoolClass $c) => count(array_intersect($c->days ?? [], array_map('intval', $data['days']))) > 0);
            if ($clash) {
                $errors[$column] = "{$message} {$clash->class_code} ({$clash->class_name}) {$clash->study_time} on overlapping days.";
            }
        }
        return $errors;
    }
}
