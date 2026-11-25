<?php

namespace Tests\Feature;

use App\Models\AcademicTerm;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\SchoolFixtures;
use Tests\TestCase;

class StudentReportScopeTest extends TestCase
{
    use RefreshDatabase, SchoolFixtures;

    private Branch $branchA;
    private Branch $branchB;
    private AcademicTerm $term;

    protected function setUp(): void
    {
        parent::setUp();
        Sanctum::actingAs(User::factory()->admin()->create());
        $this->branchA = $this->makeBranch('BR-A');
        $this->branchB = $this->makeBranch('BR-B');
        $this->term = $this->makeTerm();
    }

    private function studentPayload(array $overrides = []): array
    {
        return array_merge([
            'branch_id' => $this->branchA->id,
            'full_name' => 'Chan Sophea',
            'latin_name' => 'CHAN SOPHEA',
            'gender' => 'female',
            'date_of_birth' => '2010-05-01',
            'phone' => '012 345 678',
            'registration_date' => now()->toDateString(),
        ], $overrides);
    }

    /* ------------------------------------------------------------ Students */

    public function test_register_student_with_auto_code_and_normalised_phone(): void
    {
        $this->postJson('/api/students', $this->studentPayload())
            ->assertStatus(201)
            ->assertJsonPath('student.student_code', 'STU-000001')
            ->assertJsonPath('student.phone', '012345678')
            ->assertJsonPath('student.status', 'active');

        $this->postJson('/api/students', $this->studentPayload(['full_name' => 'Other', 'phone' => '099 888 777']))
            ->assertJsonPath('student.student_code', 'STU-000002');
    }

    public function test_student_validation(): void
    {
        $this->postJson('/api/students', [])->assertStatus(422)
            ->assertJsonValidationErrors(['branch_id', 'full_name', 'gender', 'phone', 'registration_date']);

        $this->postJson('/api/students', $this->studentPayload([
            'phone' => '12ab', 'guardian_phone' => '123', 'date_of_birth' => now()->addDay()->toDateString(),
            'registration_date' => now()->addDay()->toDateString(), 'gender' => 'x',
        ]))->assertStatus(422)->assertJsonValidationErrors(['phone', 'guardian_phone', 'guardian_name', 'date_of_birth', 'registration_date', 'gender']);

        // A guardian phone is enough when the student has no phone
        $this->postJson('/api/students', $this->studentPayload(['phone' => null, 'guardian_name' => 'Mother', 'guardian_phone' => '+855 12 345 679']))
            ->assertStatus(201)->assertJsonPath('student.guardian_phone', '+85512345679');
    }

    public function test_accidental_duplicate_registration_is_caught(): void
    {
        $this->postJson('/api/students', $this->studentPayload())->assertStatus(201);

        // Same name (different case) + same date of birth
        $this->postJson('/api/students', $this->studentPayload(['full_name' => 'chan sophea', 'phone' => '097 111 2222']))
            ->assertStatus(422)->assertJsonValidationErrors(['full_name', 'duplicate']);
        // Same name + same phone
        $this->postJson('/api/students', $this->studentPayload(['date_of_birth' => '2011-01-01']))
            ->assertStatus(422);
        // Confirmed twin / namesake
        $this->postJson('/api/students', $this->studentPayload(['confirm_duplicate' => true]))->assertStatus(201);
    }

    public function test_register_and_enroll_in_one_step_is_all_or_nothing(): void
    {
        $class = $this->makeClass($this->branchA, $this->term, ['capacity' => 1]);

        $this->postJson('/api/students', $this->studentPayload(['enrollment' => ['class_id' => $class->id, 'quantity' => 3]]))
            ->assertStatus(201)->assertJsonPath('message', 'Student registered and enrolled.');
        $this->getJson("/api/classes/{$class->id}")->assertJsonPath('class.enrolled_count', 1);

        // Class is now full: the student must NOT be created either
        $this->postJson('/api/students', $this->studentPayload(['full_name' => 'Second', 'phone' => '097 000 1111', 'enrollment' => ['class_id' => $class->id]]))
            ->assertStatus(422)->assertJsonValidationErrors(['enrollment.class_id']);
        $this->assertDatabaseMissing('students', ['full_name' => 'Second']);
    }

    public function test_student_with_enrollments_cannot_be_deleted(): void
    {
        $student = $this->makeStudent($this->branchA);
        $this->enroll($student->id, $this->makeClass($this->branchA, $this->term)->id)->assertStatus(201);
        $this->deleteJson("/api/students/{$student->id}")->assertStatus(409);
    }

    /* ------------------------------------------------------------ Branch scope */

    public function test_branch_admin_only_sees_and_manages_own_branch(): void
    {
        $mine = $this->makeStudent($this->branchA, 'Mine');
        $theirs = $this->makeStudent($this->branchB, 'Theirs');
        $theirClass = $this->makeClass($this->branchB, $this->term);

        Sanctum::actingAs(User::factory()->role('branch_admin', $this->branchA->id)->create());

        $this->getJson('/api/students')->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('students.0.id', $mine->id);
        // Asking for another branch is ignored
        $this->getJson("/api/students?branch_id={$this->branchB->id}")->assertJsonPath('meta.total', 1);
        $this->getJson("/api/students/{$theirs->id}")->assertStatus(404);
        $this->getJson("/api/classes/{$theirClass->id}")->assertStatus(404);

        $this->postJson('/api/students', $this->studentPayload(['branch_id' => $this->branchB->id]))->assertStatus(403);
        $this->postJson('/api/classes', $this->classPayload($this->branchB, $this->term, ['class_code' => 'NEW-1']))->assertStatus(403);
        $this->postJson('/api/classrooms', [
            'branch_id' => $this->branchB->id, 'classroom_code' => 'X1', 'classroom_name' => 'X', 'capacity' => 10, 'status' => 'available',
        ])->assertStatus(403);
        $this->enroll($mine->id, $theirClass->id, ['allow_cross_branch' => true])->assertStatus(422);
        // Branch admins do not manage branches or users
        $this->postJson('/api/branches', [])->assertStatus(403);
        $this->getJson('/api/users')->assertStatus(403);
    }

    public function test_teacher_sees_only_own_classes_without_money(): void
    {
        $teacher = $this->makeTeacher();
        $own = $this->makeClass($this->branchA, $this->term, ['teacher_id' => $teacher->id]);
        $other = $this->makeClass($this->branchA, $this->term, ['class_code' => 'X2']);
        $this->enroll($this->makeStudent($this->branchA)->id, $own->id)->assertStatus(201);

        Sanctum::actingAs(User::factory()->role('teacher', null, $teacher->id)->create());

        $this->getJson('/api/classes')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson("/api/classes/{$other->id}")->assertStatus(404);
        $row = $this->getJson("/api/classes/{$own->id}")->assertOk()->json('students.0');
        $this->assertArrayNotHasKey('balance', $row);
        $this->getJson('/api/students')->assertStatus(403);
        $this->postJson('/api/students', $this->studentPayload())->assertStatus(403);
    }

    /* ------------------------------------------------------------ Reports */

    public function test_student_and_capacity_reports(): void
    {
        $classA = $this->makeClass($this->branchA, $this->term, ['capacity' => 2]);
        $classB = $this->makeClass($this->branchB, $this->term, ['course_id' => $this->course('CHN')->id]);
        $this->enroll($this->makeStudent($this->branchA, 'A1')->id, $classA->id)->assertStatus(201);
        $this->enroll($this->makeStudent($this->branchA, 'A2')->id, $classA->id)->assertStatus(201);
        $this->enroll($this->makeStudent($this->branchB, 'B1')->id, $classB->id)->assertStatus(201);

        $report = $this->getJson('/api/reports/students')->assertOk();
        $this->assertSame(3, $report->json('summary.enrolled_students'));
        $this->assertCount(2, $report->json('summary.by_branch'));
        $this->assertCount(2, $report->json('summary.by_course'));

        $this->getJson("/api/reports/students?branch_id={$this->branchA->id}&all=1")
            ->assertJsonPath('summary.enrolled_students', 2)->assertJsonCount(2, 'rows');
        $this->getJson('/api/reports/students?sort=full_name&direction=asc&per_page=10')
            ->assertJsonPath('rows.0.full_name', 'A1');
        // Unknown sort columns are ignored, not injected
        $this->getJson('/api/reports/students?sort=1;drop table students')->assertOk();

        $this->getJson('/api/reports/class-capacity')
            ->assertOk()
            ->assertJsonPath('summary.classes', 2)
            ->assertJsonPath('summary.full_classes', 1);
    }

    public function test_financial_reports(): void
    {
        $class = $this->makeClass($this->branchA, $this->term, ['fee' => 100, 'fee_unit' => 'course']);
        $e1 = $this->enroll($this->makeStudent($this->branchA, 'Paid')->id, $class->id)->json('enrollment.id');
        $e2 = $this->enroll($this->makeStudent($this->branchA, 'Partial')->id, $class->id)->json('enrollment.id');
        $this->enroll($this->makeStudent($this->branchA, 'Unpaid')->id, $class->id);

        $today = now()->toDateString();
        $pay = fn ($id, $amount, $key) => $this->postJson("/api/enrollments/{$id}/payments", ['amount' => $amount, 'method' => 'cash', 'payment_date' => $today, 'idempotency_key' => $key]);
        $pay($e1, 100, 'key-aaaa-1')->assertStatus(201);
        $pay($e2, 40, 'key-aaaa-2')->assertStatus(201);
        $this->postJson("/api/enrollments/{$e1}/refunds", ['amount' => 10, 'method' => 'cash', 'payment_date' => $today, 'reason' => 'Partial refund'])->assertStatus(201);

        $this->getJson('/api/reports/payments?group=month')
            ->assertOk()
            ->assertJsonPath('summary.totals.collected', 140)
            ->assertJsonPath('summary.totals.refunded', 10)
            ->assertJsonPath('summary.totals.net', 130)
            ->assertJsonPath('summary.periods.0.period', substr($today, 0, 7));

        $this->getJson('/api/reports/payments?type=refund')->assertJsonPath('meta.total', 1);

        $this->getJson('/api/reports/balances')->assertOk()->assertJsonPath('summary.totals.balance', 170);
        $this->getJson('/api/reports/balances?payment_status=partial')->assertJsonPath('meta.total', 2);
        $this->getJson('/api/reports/balances?payment_status=unpaid')->assertJsonPath('rows.0.full_name', 'Unpaid');
    }
}
