<?php

namespace Tests\Concerns;

use App\Models\AcademicTerm;
use App\Models\Branch;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\Teacher;

/**
 * Small builders for the school structure used by the feature tests.
 */
trait SchoolFixtures
{
    protected function makeBranch(string $code = 'BR-A', string $status = 'active'): Branch
    {
        return Branch::create([
            'branch_code' => $code, 'branch_name' => "Branch {$code}", 'phone' => '012345678',
            'address' => 'Phnom Penh', 'status' => $status,
        ]);
    }

    protected function makeClassroom(Branch $branch, string $code = 'R101', int $capacity = 30): Classroom
    {
        return Classroom::create([
            'branch_id' => $branch->id, 'classroom_code' => $code, 'classroom_name' => "Room {$code}",
            'capacity' => $capacity, 'status' => 'available',
        ]);
    }

    protected function makeTerm(string $code = 'T2026', string $status = 'active'): AcademicTerm
    {
        return AcademicTerm::create([
            'term_code' => $code, 'term_name' => "Term {$code}",
            'start_date' => now()->startOfYear()->toDateString(), 'end_date' => now()->endOfYear()->toDateString(),
            'status' => $status,
        ]);
    }

    protected function course(string $code = 'ENG'): Course
    {
        return Course::where('course_code', $code)->firstOrFail();
    }

    protected function makeTeacher(string $code = 'T01'): Teacher
    {
        return Teacher::create([
            'teacher_code' => $code, 'full_name' => "Teacher {$code}", 'gender' => 'female', 'phone' => '012000111', 'status' => 'active',
        ]);
    }

    protected function classPayload(Branch $branch, AcademicTerm $term, array $overrides = []): array
    {
        return array_merge([
            'branch_id' => $branch->id,
            'course_id' => $this->course()->id,
            'course_level_id' => null,
            'academic_term_id' => $term->id,
            'classroom_id' => null,
            'teacher_id' => null,
            'class_code' => 'ENG1-A',
            'class_name' => 'English Level 1 – Evening',
            'capacity' => 25,
            'fee' => 22.50,
            'fee_unit' => 'month',
            'start_date' => now()->startOfMonth()->toDateString(),
            'end_date' => now()->endOfYear()->toDateString(),
            'days' => [1, 2, 3, 4, 5],
            'start_time' => '17:30',
            'end_time' => '19:30',
            'note' => null,
            'status' => 'open',
        ], $overrides);
    }

    protected function makeClass(Branch $branch, AcademicTerm $term, array $overrides = []): SchoolClass
    {
        $data = $this->classPayload($branch, $term, $overrides);
        $data['start_time'] .= ':00';
        $data['end_time'] .= ':00';
        return SchoolClass::create($data);
    }

    protected function makeStudent(Branch $branch, string $name = 'Sok Dara', array $overrides = []): Student
    {
        static $n = 0;
        $n++;
        return Student::create(array_merge([
            'student_code' => 'STU-T' . str_pad((string) $n, 5, '0', STR_PAD_LEFT),
            'branch_id' => $branch->id, 'full_name' => $name, 'gender' => 'male',
            'phone' => '0123' . str_pad((string) $n, 5, '0', STR_PAD_LEFT),
            'registration_date' => now()->toDateString(), 'status' => 'active',
        ], $overrides));
    }

    protected function enroll(int $studentId, int $classId, array $overrides = [])
    {
        return $this->postJson('/api/enrollments', array_merge([
            'student_id' => $studentId,
            'class_id' => $classId,
            'enrollment_date' => now()->toDateString(),
            'quantity' => 2,
        ], $overrides));
    }
}
