<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ClassroomApiTest extends TestCase
{
    use RefreshDatabase;

    private Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();
        Sanctum::actingAs(User::factory()->admin()->create());
        $this->branch = $this->makeBranch('BR-A');
    }

    private function makeBranch(string $code, string $status = 'active'): Branch
    {
        return Branch::create([
            'branch_code' => $code,
            'branch_name' => "Branch {$code}",
            'phone' => '012345678',
            'address' => 'Somewhere',
            'status' => $status,
        ]);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'branch_id' => $this->branch->id,
            'classroom_code' => 'R101',
            'classroom_name' => 'Room 101',
            'building' => 'A',
            'floor' => '1',
            'capacity' => 30,
            'description' => null,
            'status' => 'available',
        ], $overrides);
    }

    public function test_normal_user_can_read_but_not_write(): void
    {
        $classroom = Classroom::create($this->payload());
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/classrooms')->assertOk();
        $this->getJson("/api/classrooms/{$classroom->id}")->assertOk();
        $this->postJson('/api/classrooms', $this->payload(['classroom_code' => 'X']))->assertStatus(403);
        $this->deleteJson("/api/classrooms/{$classroom->id}")->assertStatus(403);
    }

    public function test_admin_can_crud_classroom(): void
    {
        $id = $this->postJson('/api/classrooms', $this->payload())
            ->assertStatus(201)
            ->assertJsonPath('classroom.branch.branch_name', 'Branch BR-A')
            ->assertJsonPath('classroom.is_available', true)
            ->json('classroom.id');

        $this->getJson("/api/classrooms/{$id}")->assertOk()->assertJsonPath('classroom.classroom_code', 'R101');

        $this->putJson("/api/classrooms/{$id}", $this->payload(['classroom_name' => 'Lab', 'capacity' => 40]))
            ->assertOk()
            ->assertJsonPath('classroom.classroom_name', 'Lab')
            ->assertJsonPath('classroom.capacity', 40);

        $this->patchJson("/api/classrooms/{$id}/status", ['status' => 'maintenance'])
            ->assertOk()
            ->assertJsonPath('classroom.status', 'maintenance')
            ->assertJsonPath('classroom.is_available', false);

        $this->deleteJson("/api/classrooms/{$id}")->assertOk();
        $this->assertDatabaseMissing('classrooms', ['id' => $id]);
    }

    public function test_classroom_validation(): void
    {
        $this->postJson('/api/classrooms', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['branch_id', 'classroom_code', 'classroom_name', 'capacity', 'status']);

        $this->postJson('/api/classrooms', $this->payload(['capacity' => 0]))
            ->assertStatus(422)->assertJsonValidationErrors(['capacity']);

        $this->postJson('/api/classrooms', $this->payload(['branch_id' => 99999]))
            ->assertStatus(422)->assertJsonValidationErrors(['branch_id']);
    }

    public function test_classroom_code_unique_per_branch(): void
    {
        $this->postJson('/api/classrooms', $this->payload())->assertStatus(201);
        $this->postJson('/api/classrooms', $this->payload())
            ->assertStatus(422)->assertJsonValidationErrors(['classroom_code']);

        // Same code in a different branch is allowed
        $other = $this->makeBranch('BR-B');
        $this->postJson('/api/classrooms', $this->payload(['branch_id' => $other->id]))->assertStatus(201);
    }

    public function test_inactive_branch_cannot_receive_new_classrooms(): void
    {
        $inactive = $this->makeBranch('BR-X', 'inactive');

        $this->postJson('/api/classrooms', $this->payload(['branch_id' => $inactive->id]))
            ->assertStatus(422)->assertJsonValidationErrors(['branch_id']);

        // Moving an existing classroom into an inactive branch is also rejected
        $id = $this->postJson('/api/classrooms', $this->payload())->json('classroom.id');
        $this->putJson("/api/classrooms/{$id}", $this->payload(['branch_id' => $inactive->id]))
            ->assertStatus(422)->assertJsonValidationErrors(['branch_id']);
    }

    public function test_classroom_in_inactive_branch_is_not_available(): void
    {
        $id = $this->postJson('/api/classrooms', $this->payload())->json('classroom.id');
        $this->branch->update(['status' => 'inactive']);

        $this->getJson("/api/classrooms/{$id}")->assertOk()->assertJsonPath('classroom.is_available', false);
    }

    public function test_search_filters_and_pagination(): void
    {
        $other = $this->makeBranch('BR-B');
        Classroom::create($this->payload(['classroom_code' => 'R101', 'classroom_name' => 'Physics Lab']));
        Classroom::create($this->payload(['classroom_code' => 'R102', 'classroom_name' => 'Room 102', 'status' => 'inactive']));
        Classroom::create($this->payload(['branch_id' => $other->id, 'classroom_code' => 'R201', 'classroom_name' => 'Room 201']));

        $this->getJson('/api/classrooms?keyword=Physics')->assertOk()->assertJsonCount(1, 'classrooms');
        $this->getJson("/api/classrooms?branch_id={$other->id}")
            ->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonPath('classrooms.0.branch.branch_code', 'BR-B');
        $this->getJson('/api/classrooms?status=inactive')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson('/api/classrooms?per_page=10')
            ->assertOk()->assertJsonPath('meta.per_page', 10)->assertJsonPath('meta.total', 3);
    }

    public function test_dashboard_summary(): void
    {
        Classroom::create($this->payload());
        $this->getJson('/api/dashboard')
            ->assertOk()
            ->assertJsonPath('summary.branches.total', 1)
            ->assertJsonPath('summary.classrooms.available', 1)
            ->assertJsonPath('summary.classrooms.total_capacity', 30);
    }
}
