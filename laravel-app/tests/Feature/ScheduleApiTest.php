<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ScheduleApiTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;
    private Classroom $room1;
    private Classroom $room2;
    private Teacher $teacherA;
    private Teacher $teacherB;
    private Course $english;
    private Course $computer;

    protected function setUp(): void
    {
        parent::setUp();
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->branch = Branch::create(['branch_code' => 'PP', 'branch_name' => 'Phnom Penh', 'phone' => '012', 'address' => 'x', 'status' => 'active']);
        $this->room1 = $this->makeRoom('R101');
        $this->room2 = $this->makeRoom('R102');
        $this->teacherA = $this->makeTeacher('T001', 'Sok Dara');
        $this->teacherB = $this->makeTeacher('T002', 'Chan Sophea');
        // Seeded by the migration
        $this->english = Course::where('course_code', 'ENG')->firstOrFail();
        $this->computer = Course::where('course_code', 'COMP')->firstOrFail();
    }

    private function makeRoom(string $code, string $status = 'available'): Classroom
    {
        return Classroom::create(['branch_id' => $this->branch->id, 'classroom_code' => $code, 'classroom_name' => "Room {$code}", 'capacity' => 30, 'status' => $status]);
    }

    private function makeTeacher(string $code, string $name, string $status = 'active'): Teacher
    {
        return Teacher::create(['teacher_code' => $code, 'full_name' => $name, 'gender' => 'male', 'phone' => '012345678', 'status' => $status]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'course_id' => $this->english->id,
            'teacher_id' => $this->teacherA->id,
            'classroom_id' => $this->room1->id,
            'days' => [1, 2, 3, 4, 5],
            'start_time' => '17:30',
            'end_time' => '19:00',
            'note' => null,
            'status' => 'active',
        ], $overrides);
    }

    public function test_three_school_courses_are_seeded(): void
    {
        $this->getJson('/api/courses/options')
            ->assertOk()
            ->assertJsonCount(3, 'courses');
        $this->assertDatabaseHas('courses', ['course_code' => 'CHN', 'course_name' => 'Chinese Language']);
    }

    public function test_admin_can_crud_schedule(): void
    {
        $id = $this->postJson('/api/schedules', $this->payload())
            ->assertStatus(201)
            ->assertJsonPath('schedule.days_label', 'Mon–Fri')
            ->assertJsonPath('schedule.start_time', '17:30')
            ->assertJsonPath('schedule.teacher.full_name', 'Sok Dara')
            ->assertJsonPath('schedule.course.course_name', 'English Language')
            ->assertJsonPath('schedule.classroom.classroom_code', 'R101')
            ->assertJsonPath('schedule.classroom.branch.branch_name', 'Phnom Penh')
            ->json('schedule.id');

        $this->getJson("/api/schedules/{$id}")->assertOk()->assertJsonPath('schedule.end_time', '19:00');

        $this->putJson("/api/schedules/{$id}", $this->payload(['days' => [6, 7], 'start_time' => '08:00', 'end_time' => '11:00']))
            ->assertOk()->assertJsonPath('schedule.days', [6, 7])->assertJsonPath('schedule.days_label', 'Sat, Sun');

        $this->patchJson("/api/schedules/{$id}/status", ['status' => 'inactive'])
            ->assertOk()->assertJsonPath('schedule.status', 'inactive');

        $this->deleteJson("/api/schedules/{$id}")->assertOk();
        $this->assertDatabaseMissing('schedules', ['id' => $id]);
    }

    public function test_validation(): void
    {
        $this->postJson('/api/schedules', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['course_id', 'teacher_id', 'classroom_id', 'days', 'start_time', 'end_time', 'status']);

        $this->postJson('/api/schedules', $this->payload(['start_time' => '19:00', 'end_time' => '18:00', 'days' => [8]]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['end_time', 'days.0']);

        $this->postJson('/api/schedules', $this->payload(['start_time' => '25:00']))
            ->assertStatus(422)->assertJsonValidationErrors(['start_time']);
    }

    public function test_classroom_cannot_be_double_booked(): void
    {
        $this->postJson('/api/schedules', $this->payload())->assertStatus(201);

        // Different teacher, same room, overlapping time on Wednesday
        $this->postJson('/api/schedules', $this->payload(['teacher_id' => $this->teacherB->id, 'days' => [3], 'start_time' => '18:00', 'end_time' => '20:00']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['classroom_id'])
            ->assertJsonPath('errors.classroom_id.0', fn ($m) => str_contains($m, 'already booked') && str_contains($m, 'Sok Dara'));
    }

    public function test_teacher_cannot_teach_two_places_at_once(): void
    {
        $this->postJson('/api/schedules', $this->payload())->assertStatus(201);

        $this->postJson('/api/schedules', $this->payload(['classroom_id' => $this->room2->id, 'course_id' => $this->computer->id, 'days' => [1], 'start_time' => '17:00', 'end_time' => '18:00']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['teacher_id']);
    }

    public function test_non_overlapping_sessions_are_allowed(): void
    {
        $this->postJson('/api/schedules', $this->payload())->assertStatus(201);

        // Back-to-back in the same room with the same teacher (19:00 starts exactly when 17:30–19:00 ends)
        $this->postJson('/api/schedules', $this->payload(['start_time' => '19:00', 'end_time' => '20:30']))->assertStatus(201);
        // Same time but on the weekend
        $this->postJson('/api/schedules', $this->payload(['days' => [6, 7]]))->assertStatus(201);
        // Same time, different room AND different teacher
        $this->postJson('/api/schedules', $this->payload(['classroom_id' => $this->room2->id, 'teacher_id' => $this->teacherB->id]))->assertStatus(201);
    }

    public function test_inactive_sessions_do_not_block_and_reactivation_is_checked(): void
    {
        $first = $this->postJson('/api/schedules', $this->payload(['status' => 'inactive']))->assertStatus(201)->json('schedule.id');
        $this->postJson('/api/schedules', $this->payload())->assertStatus(201);

        // Re-activating the first one would now double-book
        $this->patchJson("/api/schedules/{$first}/status", ['status' => 'active'])->assertStatus(422);
    }

    public function test_editing_a_session_does_not_conflict_with_itself(): void
    {
        $id = $this->postJson('/api/schedules', $this->payload())->json('schedule.id');
        $this->putJson("/api/schedules/{$id}", $this->payload(['end_time' => '19:30']))->assertOk();
    }

    public function test_unusable_resources_are_rejected(): void
    {
        $inactiveTeacher = $this->makeTeacher('T009', 'Inactive', 'inactive');
        $maintenanceRoom = $this->makeRoom('R999', 'maintenance');
        $this->english->update(['status' => 'inactive']);

        $this->postJson('/api/schedules', $this->payload([
            'teacher_id' => $inactiveTeacher->id, 'classroom_id' => $maintenanceRoom->id,
        ]))->assertStatus(422)->assertJsonValidationErrors(['teacher_id', 'classroom_id', 'course_id']);

        $this->branch->update(['status' => 'inactive']);
        $this->english->update(['status' => 'active']);
        $this->postJson('/api/schedules', $this->payload())
            ->assertStatus(422)->assertJsonValidationErrors(['classroom_id']);
    }

    public function test_filters_and_timetable(): void
    {
        $this->postJson('/api/schedules', $this->payload())->assertStatus(201);
        $this->postJson('/api/schedules', $this->payload(['classroom_id' => $this->room2->id, 'teacher_id' => $this->teacherB->id, 'course_id' => $this->computer->id, 'days' => [6]]))->assertStatus(201);

        $this->getJson("/api/schedules?teacher_id={$this->teacherB->id}")->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson("/api/schedules?course_id={$this->english->id}")->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson("/api/schedules?branch_id={$this->branch->id}")->assertOk()->assertJsonPath('meta.total', 2);
        $this->getJson('/api/schedules?day=6')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson('/api/schedules?keyword=Sophea')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson("/api/schedules/timetable?classroom_id={$this->room1->id}")->assertOk()->assertJsonCount(1, 'schedules');
    }

    public function test_classroom_shows_its_teachers_and_hours(): void
    {
        $this->postJson('/api/schedules', $this->payload())->assertStatus(201);

        $this->getJson("/api/classrooms/{$this->room1->id}")
            ->assertOk()
            ->assertJsonPath('classroom.schedules_count', 1)
            ->assertJsonPath('classroom.schedules.0.teacher.full_name', 'Sok Dara')
            ->assertJsonPath('classroom.schedules.0.course.course_name', 'English Language')
            ->assertJsonPath('classroom.schedules.0.start_time', '17:30');

        $this->getJson("/api/teachers/{$this->teacherA->id}")
            ->assertOk()
            ->assertJsonPath('teacher.schedules.0.classroom.classroom_code', 'R101');
    }

    public function test_scheduled_resources_cannot_be_deleted(): void
    {
        $this->postJson('/api/schedules', $this->payload())->assertStatus(201);

        $this->deleteJson("/api/classrooms/{$this->room1->id}")->assertStatus(409);
        $this->deleteJson("/api/teachers/{$this->teacherA->id}")->assertStatus(409);
        $this->deleteJson("/api/courses/{$this->english->id}")->assertStatus(409);
    }

    public function test_normal_user_can_view_but_not_change_schedule(): void
    {
        $id = $this->postJson('/api/schedules', $this->payload())->json('schedule.id');
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/schedules')->assertOk();
        $this->getJson('/api/schedules/timetable')->assertOk();
        $this->getJson('/api/teachers')->assertOk();
        $this->postJson('/api/schedules', $this->payload(['days' => [6]]))->assertStatus(403);
        $this->deleteJson("/api/schedules/{$id}")->assertStatus(403);
        $this->postJson('/api/teachers', [])->assertStatus(403);
        $this->postJson('/api/courses', [])->assertStatus(403);
    }

    public function test_dashboard_includes_schedule_summary(): void
    {
        $this->postJson('/api/schedules', $this->payload(['days' => [1, 2, 3, 4, 5, 6, 7]]))->assertStatus(201);

        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('summary.teachers.total', 2)
            ->assertJsonPath('summary.schedules.active', 1)
            ->assertJsonCount(3, 'summary.courses')
            ->assertJsonCount(1, 'summary.today');
    }
}
