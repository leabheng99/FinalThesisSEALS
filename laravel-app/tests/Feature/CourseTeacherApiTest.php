<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CourseTeacherApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Sanctum::actingAs(User::factory()->admin()->create());
    }

    public function test_course_crud_and_validation(): void
    {
        $this->postJson('/api/courses', [])->assertStatus(422)->assertJsonValidationErrors(['course_code', 'course_name', 'status']);
        $this->postJson('/api/courses', ['course_code' => 'ENG', 'course_name' => 'Dup', 'status' => 'active'])
            ->assertStatus(422)->assertJsonValidationErrors(['course_code']);

        $id = $this->postJson('/api/courses', ['course_code' => 'KHM', 'course_name' => 'Khmer Literature', 'status' => 'active'])
            ->assertStatus(201)->assertJsonPath('course.schedules_count', 0)->json('course.id');

        $this->getJson('/api/courses?keyword=Khmer')->assertOk()->assertJsonPath('meta.total', 1);
        $this->putJson("/api/courses/{$id}", ['course_code' => 'KHM', 'course_name' => 'Khmer', 'status' => 'active'])
            ->assertOk()->assertJsonPath('course.course_name', 'Khmer');
        $this->patchJson("/api/courses/{$id}/status", ['status' => 'inactive'])->assertOk()->assertJsonPath('course.status', 'inactive');
        $this->getJson('/api/courses?status=inactive')->assertOk()->assertJsonPath('meta.total', 1);
        $this->deleteJson("/api/courses/{$id}")->assertOk();
    }

    public function test_teacher_crud_and_validation(): void
    {
        $this->postJson('/api/teachers', [])
            ->assertStatus(422)->assertJsonValidationErrors(['teacher_code', 'full_name', 'gender', 'phone', 'status']);
        $this->postJson('/api/teachers', ['teacher_code' => 'T1', 'full_name' => 'X', 'gender' => 'other', 'phone' => 'abc', 'email' => 'bad', 'status' => 'active'])
            ->assertStatus(422)->assertJsonValidationErrors(['gender', 'phone', 'email']);

        $data = ['teacher_code' => 'T001', 'full_name' => 'Sok Dara', 'gender' => 'male', 'phone' => '012 345 678', 'email' => 'dara@school.test', 'status' => 'active'];
        $id = $this->postJson('/api/teachers', $data)->assertStatus(201)->json('teacher.id');
        $this->postJson('/api/teachers', $data)->assertStatus(422)->assertJsonValidationErrors(['teacher_code']);

        $this->getJson('/api/teachers?keyword=Dara')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson('/api/teachers/options')->assertOk()->assertJsonCount(1, 'teachers');
        $this->putJson("/api/teachers/{$id}", array_merge($data, ['full_name' => 'Sok Dara Jr']))->assertOk()->assertJsonPath('teacher.full_name', 'Sok Dara Jr');
        $this->patchJson("/api/teachers/{$id}/status", ['status' => 'inactive'])->assertOk();
        $this->getJson("/api/teachers/{$id}")->assertOk()->assertJsonPath('teacher.schedules', []);
        $this->deleteJson("/api/teachers/{$id}")->assertOk();
        $this->assertDatabaseMissing('teachers', ['id' => $id]);
    }
}
