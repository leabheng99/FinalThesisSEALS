<?php

namespace Tests\Feature;

use App\Models\AcademicTerm;
use App\Models\Branch;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\SchoolFixtures;
use Tests\TestCase;

class ClassEnrollmentTest extends TestCase
{
    use RefreshDatabase, SchoolFixtures;

    private Branch $branch;
    private AcademicTerm $term;

    protected function setUp(): void
    {
        parent::setUp();
        Sanctum::actingAs(User::factory()->admin()->create());
        $this->branch = $this->makeBranch();
        $this->term = $this->makeTerm();
    }

    /* ------------------------------------------------------------ Classes */

    public function test_admin_can_create_class_with_classroom_of_same_branch(): void
    {
        $room = $this->makeClassroom($this->branch, 'R101', 30);

        $this->postJson('/api/classes', $this->classPayload($this->branch, $this->term, ['classroom_id' => $room->id]))
            ->assertStatus(201)
            ->assertJsonPath('class.enrolled_count', 0)
            ->assertJsonPath('class.effective_capacity', 25)
            ->assertJsonPath('class.is_full', false)
            ->assertJsonPath('class.study_time', '17:30–19:30');
    }

    public function test_class_validation(): void
    {
        $this->postJson('/api/classes', [])->assertStatus(422)->assertJsonValidationErrors([
            'branch_id', 'course_id', 'academic_term_id', 'class_code', 'class_name', 'capacity', 'fee', 'fee_unit', 'start_date', 'end_date', 'status',
        ]);

        $this->postJson('/api/classes', $this->classPayload($this->branch, $this->term, [
            'capacity' => 0, 'fee' => -1, 'end_date' => '2000-01-01', 'start_time' => '19:00', 'end_time' => '18:00',
        ]))->assertStatus(422)->assertJsonValidationErrors(['capacity', 'fee', 'end_date', 'end_time']);
    }

    public function test_classroom_must_belong_to_the_class_branch_and_be_big_enough(): void
    {
        $other = $this->makeBranch('BR-B');
        $foreignRoom = $this->makeClassroom($other, 'R201', 40);
        $smallRoom = $this->makeClassroom($this->branch, 'R102', 10);

        $this->postJson('/api/classes', $this->classPayload($this->branch, $this->term, ['classroom_id' => $foreignRoom->id]))
            ->assertStatus(422)->assertJsonValidationErrors(['classroom_id']);

        $this->postJson('/api/classes', $this->classPayload($this->branch, $this->term, ['classroom_id' => $smallRoom->id, 'capacity' => 25]))
            ->assertStatus(422)->assertJsonValidationErrors(['capacity']);
    }

    public function test_level_must_belong_to_course_and_dates_must_be_within_term(): void
    {
        $chineseLevel = $this->course('CHN')->levels()->create(['level_name' => 'HSK 1', 'status' => 'active']);

        $this->postJson('/api/classes', $this->classPayload($this->branch, $this->term, ['course_level_id' => $chineseLevel->id]))
            ->assertStatus(422)->assertJsonValidationErrors(['course_level_id']);

        $this->postJson('/api/classes', $this->classPayload($this->branch, $this->term, [
            'end_date' => now()->addYears(2)->toDateString(),
        ]))->assertStatus(422)->assertJsonValidationErrors(['start_date']);
    }

    public function test_open_classes_cannot_double_book_a_classroom_or_teacher(): void
    {
        $room = $this->makeClassroom($this->branch);
        $teacher = $this->makeTeacher();
        $this->makeClass($this->branch, $this->term, ['classroom_id' => $room->id, 'teacher_id' => $teacher->id]);

        $this->postJson('/api/classes', $this->classPayload($this->branch, $this->term, [
            'class_code' => 'ENG1-B', 'classroom_id' => $room->id, 'teacher_id' => $teacher->id, 'days' => [1], 'start_time' => '18:00', 'end_time' => '20:00',
        ]))->assertStatus(422)->assertJsonValidationErrors(['classroom_id', 'teacher_id']);

        // Back-to-back is fine
        $this->postJson('/api/classes', $this->classPayload($this->branch, $this->term, [
            'class_code' => 'ENG1-C', 'classroom_id' => $room->id, 'teacher_id' => $teacher->id, 'start_time' => '19:30', 'end_time' => '21:00',
        ]))->assertStatus(201);
    }

    /* ------------------------------------------------------------ Enrollment */

    public function test_enrollment_calculates_fees_and_discount(): void
    {
        $class = $this->makeClass($this->branch, $this->term);
        $student = $this->makeStudent($this->branch);

        $this->enroll($student->id, $class->id, ['quantity' => 2, 'discount_type' => 'percent', 'discount_value' => 10])
            ->assertStatus(201)
            ->assertJsonPath('enrollment.unit_price', 22.5)
            ->assertJsonPath('enrollment.subtotal', 45)
            ->assertJsonPath('enrollment.discount_amount', 4.5)
            ->assertJsonPath('enrollment.total_fee', 40.5)
            ->assertJsonPath('enrollment.balance', 40.5)
            ->assertJsonPath('enrollment.payment_status', 'unpaid');
    }

    public function test_capacity_is_enforced_and_full_status_reported(): void
    {
        $class = $this->makeClass($this->branch, $this->term, ['capacity' => 2]);
        $a = $this->makeStudent($this->branch, 'A');
        $b = $this->makeStudent($this->branch, 'B');
        $c = $this->makeStudent($this->branch, 'C');

        $this->enroll($a->id, $class->id)->assertStatus(201);
        $this->enroll($b->id, $class->id)->assertStatus(201);

        $this->getJson("/api/classes/{$class->id}")
            ->assertOk()
            ->assertJsonPath('class.enrolled_count', 2)
            ->assertJsonPath('class.is_full', true)
            ->assertJsonPath('class.available_seats', 0)
            ->assertJsonCount(2, 'students');
        $this->getJson('/api/classes?availability=full')->assertJsonPath('meta.total', 1);

        $this->enroll($c->id, $class->id)->assertStatus(422)->assertJsonValidationErrors(['class_id']);

        // Override needs a reason, then is recorded
        $this->enroll($c->id, $class->id, ['override_capacity' => true])->assertStatus(422)->assertJsonValidationErrors(['override_reason']);
        $this->enroll($c->id, $class->id, ['override_capacity' => true, 'override_reason' => 'Approved by director'])
            ->assertStatus(201)->assertJsonPath('enrollment.capacity_override', true);
        $this->assertDatabaseHas('audit_logs', ['action' => 'capacity_override']);
    }

    public function test_classroom_capacity_also_limits_enrollment(): void
    {
        $room = $this->makeClassroom($this->branch, 'R101', 30);
        $class = $this->makeClass($this->branch, $this->term, ['classroom_id' => $room->id, 'capacity' => 30]);
        $room->update(['capacity' => 1]);

        $this->enroll($this->makeStudent($this->branch, 'A')->id, $class->id)->assertStatus(201);
        $this->enroll($this->makeStudent($this->branch, 'B')->id, $class->id)->assertStatus(422);
    }

    public function test_class_status_changes_and_reopening_is_rechecked(): void
    {
        $room = $this->makeClassroom($this->branch, 'R101', 30);
        $teacher = $this->makeTeacher();
        $class = $this->makeClass($this->branch, $this->term, ['classroom_id' => $room->id, 'teacher_id' => $teacher->id, 'capacity' => 30]);
        // The room was made smaller later: the class can still be closed
        $room->update(['capacity' => 20]);
        $this->patchJson("/api/classes/{$class->id}/status", ['status' => 'closed'])->assertOk()->assertJsonPath('class.status', 'closed');

        // Meanwhile another class took the room and the teacher at the same time
        $this->postJson('/api/classes', $this->classPayload($this->branch, $this->term, [
            'class_code' => 'ENG1-B', 'classroom_id' => $room->id, 'teacher_id' => $teacher->id, 'capacity' => 20,
        ]))->assertStatus(201);

        // Re-opening the first class is checked again
        $this->patchJson("/api/classes/{$class->id}/status", ['status' => 'open'])
            ->assertStatus(422)->assertJsonValidationErrors(['classroom_id', 'teacher_id']);
    }

    public function test_non_admin_cannot_override_capacity(): void
    {
        $class = $this->makeClass($this->branch, $this->term, ['capacity' => 1]);
        $this->enroll($this->makeStudent($this->branch, 'A')->id, $class->id)->assertStatus(201);

        Sanctum::actingAs(User::factory()->role('registrar')->create());
        $this->enroll($this->makeStudent($this->branch, 'B')->id, $class->id, ['override_capacity' => true, 'override_reason' => 'Please let me'])
            ->assertStatus(422)->assertJsonValidationErrors(['class_id']);
    }

    public function test_duplicate_active_enrollment_is_rejected_but_reenrolling_after_withdrawal_is_allowed(): void
    {
        $class = $this->makeClass($this->branch, $this->term);
        $student = $this->makeStudent($this->branch);

        $id = $this->enroll($student->id, $class->id)->assertStatus(201)->json('enrollment.id');
        $this->enroll($student->id, $class->id)->assertStatus(422)->assertJsonValidationErrors(['class_id']);

        $this->patchJson("/api/enrollments/{$id}/status", ['status' => 'withdrawn'])->assertOk();
        $this->enroll($student->id, $class->id)->assertStatus(201);

        // The old one cannot be re-activated while the new one is active
        $this->patchJson("/api/enrollments/{$id}/status", ['status' => 'active'])->assertStatus(422);
    }

    public function test_database_unique_index_blocks_a_second_active_enrollment(): void
    {
        $class = $this->makeClass($this->branch, $this->term);
        $student = $this->makeStudent($this->branch);
        $row = ['student_id' => $student->id, 'class_id' => $class->id, 'enrollment_date' => now()->toDateString(),
            'start_date' => now()->toDateString(), 'end_date' => now()->toDateString(), 'unit_price' => 1, 'subtotal' => 1,
            'total_fee' => 1, 'balance' => 1, 'status' => 'active'];
        Enrollment::create($row);

        $this->expectException(\Illuminate\Database\QueryException::class);
        Enrollment::create($row);
    }

    public function test_enrollment_checks_branch_course_status_and_dates(): void
    {
        $class = $this->makeClass($this->branch, $this->term);
        $student = $this->makeStudent($this->branch);

        // Class must match the branch / course chosen on the form
        $this->enroll($student->id, $class->id, ['course_id' => $this->course('CHN')->id])->assertStatus(422)->assertJsonValidationErrors(['class_id']);
        $this->enroll($student->id, $class->id, ['branch_id' => $this->makeBranch('BR-X')->id])->assertStatus(422)->assertJsonValidationErrors(['class_id']);
        // Not after the class has ended
        $this->enroll($student->id, $class->id, ['enrollment_date' => now()->addYear()->toDateString()])->assertStatus(422)->assertJsonValidationErrors(['enrollment_date']);
        // Closed class
        $class->update(['status' => 'closed']);
        $this->enroll($student->id, $class->id)->assertStatus(422)->assertJsonValidationErrors(['class_id']);
        $class->update(['status' => 'open']);
        // Inactive term
        $this->term->update(['status' => 'inactive']);
        $this->enroll($student->id, $class->id)->assertStatus(422);
        $this->term->update(['status' => 'active']);
        // Inactive student
        $student->update(['status' => 'dropped']);
        $this->enroll($student->id, $class->id)->assertStatus(422)->assertJsonValidationErrors(['student_id']);
    }

    public function test_cross_branch_enrollment_needs_explicit_authorization(): void
    {
        $otherBranch = $this->makeBranch('BR-B');
        $class = $this->makeClass($otherBranch, $this->term);
        $student = $this->makeStudent($this->branch);

        $this->enroll($student->id, $class->id)->assertStatus(422)->assertJsonValidationErrors(['class_id']);
        $this->enroll($student->id, $class->id, ['allow_cross_branch' => true])->assertStatus(201)->assertJsonPath('enrollment.cross_branch', true);
    }

    public function test_class_capacity_cannot_drop_below_enrolled_and_classroom_capacity_cannot_drop_below_occupancy(): void
    {
        $room = $this->makeClassroom($this->branch, 'R101', 30);
        $class = $this->makeClass($this->branch, $this->term, ['classroom_id' => $room->id, 'capacity' => 5]);
        $this->enroll($this->makeStudent($this->branch, 'A')->id, $class->id)->assertStatus(201);
        $this->enroll($this->makeStudent($this->branch, 'B')->id, $class->id)->assertStatus(201);

        $this->putJson("/api/classes/{$class->id}", $this->classPayload($this->branch, $this->term, ['classroom_id' => $room->id, 'capacity' => 1]))
            ->assertStatus(422)->assertJsonValidationErrors(['capacity']);

        $this->putJson("/api/classrooms/{$room->id}", [
            'branch_id' => $this->branch->id, 'classroom_code' => 'R101', 'classroom_name' => 'Room', 'capacity' => 1, 'status' => 'available',
        ])->assertStatus(422)->assertJsonValidationErrors(['capacity']);

        $this->getJson("/api/classrooms/{$room->id}")->assertJsonPath('classroom.current_occupancy', 2);
    }

    public function test_class_and_course_with_enrollments_cannot_be_deleted(): void
    {
        $class = $this->makeClass($this->branch, $this->term);
        $this->enroll($this->makeStudent($this->branch)->id, $class->id)->assertStatus(201);

        $this->deleteJson("/api/classes/{$class->id}")->assertStatus(409);
        $this->deleteJson("/api/courses/{$class->course_id}")->assertStatus(409);
        $this->deleteJson("/api/terms/{$this->term->id}")->assertStatus(409);
        $this->deleteJson("/api/branches/{$this->branch->id}")->assertStatus(409);
    }

    public function test_fees_cannot_change_after_payment(): void
    {
        $class = $this->makeClass($this->branch, $this->term);
        $id = $this->enroll($this->makeStudent($this->branch)->id, $class->id)->json('enrollment.id');

        $this->putJson("/api/enrollments/{$id}", ['discount_type' => 'amount', 'discount_value' => 5])
            ->assertOk()->assertJsonPath('enrollment.total_fee', 40);

        $this->postJson("/api/enrollments/{$id}/payments", ['amount' => 10, 'method' => 'cash', 'payment_date' => now()->toDateString(), 'idempotency_key' => 'key-00000001'])
            ->assertStatus(201);

        $this->putJson("/api/enrollments/{$id}", ['discount_type' => 'none'])->assertStatus(422);
        $this->deleteJson("/api/enrollments/{$id}")->assertStatus(409);
    }
}
