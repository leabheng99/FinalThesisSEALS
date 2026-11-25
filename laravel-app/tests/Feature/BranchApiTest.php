<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Classroom;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BranchApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Sanctum::actingAs(User::factory()->admin()->create());
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'branch_code' => 'BR-001',
            'branch_name' => 'Main Campus',
            'phone' => '+855 12 345 678',
            'email' => 'main@school.test',
            'address' => 'Street 1, Phnom Penh',
            'city' => 'Phnom Penh',
            'description' => null,
            'status' => 'active',
        ], $overrides);
    }

    public function test_normal_user_can_read_but_not_write(): void
    {
        $branch = Branch::create($this->payload());
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/branches')->assertOk();
        $this->getJson("/api/branches/{$branch->id}")->assertOk();
        $this->getJson('/api/branches/options')->assertOk();
        $this->postJson('/api/branches', $this->payload(['branch_code' => 'X']))->assertStatus(403);
        $this->putJson("/api/branches/{$branch->id}", $this->payload())->assertStatus(403);
        $this->patchJson("/api/branches/{$branch->id}/status", ['status' => 'inactive'])->assertStatus(403);
        $this->deleteJson("/api/branches/{$branch->id}")->assertStatus(403);
    }

    public function test_admin_can_crud_branch(): void
    {
        $id = $this->postJson('/api/branches', $this->payload())
            ->assertStatus(201)
            ->assertJsonPath('branch.branch_code', 'BR-001')
            ->assertJsonPath('branch.classrooms_count', 0)
            ->json('branch.id');

        $this->getJson("/api/branches/{$id}")->assertOk()->assertJsonPath('branch.branch_name', 'Main Campus');

        $this->putJson("/api/branches/{$id}", $this->payload(['branch_name' => 'Renamed']))
            ->assertOk()->assertJsonPath('branch.branch_name', 'Renamed');

        $this->patchJson("/api/branches/{$id}/status", ['status' => 'inactive'])
            ->assertOk()->assertJsonPath('branch.status', 'inactive');

        $this->deleteJson("/api/branches/{$id}")->assertOk();
        $this->assertDatabaseMissing('branches', ['id' => $id]);
        $this->getJson("/api/branches/{$id}")->assertStatus(404);
    }

    public function test_branch_validation(): void
    {
        $this->postJson('/api/branches', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['branch_code', 'branch_name', 'phone', 'address', 'status']);

        $this->postJson('/api/branches', $this->payload(['email' => 'not-an-email', 'status' => 'closed', 'phone' => 'abc']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'status', 'phone']);
    }

    public function test_branch_code_must_be_unique(): void
    {
        $this->postJson('/api/branches', $this->payload())->assertStatus(201);
        $this->postJson('/api/branches', $this->payload())
            ->assertStatus(422)->assertJsonValidationErrors(['branch_code']);

        // Updating a branch with its own code is allowed
        $branch = Branch::first();
        $this->putJson("/api/branches/{$branch->id}", $this->payload())->assertOk();
    }

    public function test_search_filter_and_pagination(): void
    {
        Branch::create($this->payload(['branch_code' => 'PP-01', 'branch_name' => 'Phnom Penh']));
        Branch::create($this->payload(['branch_code' => 'SR-01', 'branch_name' => 'Siem Reap', 'status' => 'inactive']));
        Branch::create($this->payload(['branch_code' => 'BB-01', 'branch_name' => 'Battambang']));

        $this->getJson('/api/branches?keyword=Siem')
            ->assertOk()->assertJsonCount(1, 'branches')->assertJsonPath('branches.0.branch_code', 'SR-01');
        $this->getJson('/api/branches?status=active')->assertOk()->assertJsonPath('meta.total', 2);
        $this->getJson('/api/branches?per_page=10&page=1')
            ->assertOk()->assertJsonPath('meta.per_page', 10)->assertJsonPath('meta.last_page', 1);
        $this->getJson('/api/branches?per_page=7')->assertStatus(422);
        $this->getJson('/api/branches/options')->assertOk()->assertJsonCount(3, 'branches');
    }

    public function test_classroom_stats_and_delete_protection(): void
    {
        $branch = Branch::create($this->payload());
        Classroom::create(['branch_id' => $branch->id, 'classroom_code' => 'R101', 'classroom_name' => 'Room 101', 'capacity' => 30, 'status' => 'available']);
        Classroom::create(['branch_id' => $branch->id, 'classroom_code' => 'R102', 'classroom_name' => 'Room 102', 'capacity' => 20, 'status' => 'maintenance']);

        $this->getJson('/api/branches')
            ->assertOk()
            ->assertJsonPath('branches.0.classrooms_count', 2)
            ->assertJsonPath('branches.0.available_classrooms_count', 1)
            ->assertJsonPath('branches.0.total_capacity', 50);

        $this->getJson("/api/branches/{$branch->id}")
            ->assertOk()
            ->assertJsonCount(2, 'branch.classrooms')
            ->assertJsonPath('branch.classrooms.0.is_available', true);

        $this->deleteJson("/api/branches/{$branch->id}")->assertStatus(409);
        $this->assertDatabaseHas('branches', ['id' => $branch->id]);
    }
}
