<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserApiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private \App\Models\Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->admin()->create();
        $this->branch = \App\Models\Branch::create(['branch_code' => 'B0', 'branch_name' => 'B0', 'phone' => '012345678', 'address' => 'x', 'status' => 'active']);
        Sanctum::actingAs($this->admin);
    }

    public function test_normal_user_cannot_manage_users(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/users')->assertStatus(403);
    }

    public function test_admin_can_crud_users(): void
    {
        $id = $this->postJson('/api/users', [
            'name' => 'Teacher', 'username' => 'teacher1', 'password' => 'Secret123',
            'role_id' => $this->roleId('admin'), 'branch_id' => $this->branch->id, 'status' => 'ENABLED',
        ])->assertStatus(201)->json('user.id');

        $this->getJson('/api/users?keyword=Teacher')->assertOk()->assertJsonPath('meta.total', 1);
        $this->getJson("/api/users/{$id}")->assertOk()->assertJsonPath('user.username', 'teacher1');

        $this->putJson("/api/users/{$id}", [
            'name' => 'Teacher 2', 'username' => 'teacher1', 'password' => '',
            'role_id' => $this->roleId('admin'), 'branch_id' => $this->branch->id, 'status' => 'ENABLED',
        ])->assertOk()->assertJsonPath('user.name', 'Teacher 2');

        $this->patchJson("/api/users/{$id}/status", ['status' => 'DISABLED'])
            ->assertOk()->assertJsonPath('user.status', 'DISABLED');

        $this->deleteJson("/api/users/{$id}")->assertOk();
        $this->assertDatabaseMissing('users', ['id' => $id]);
    }

    public function test_user_validation(): void
    {
        $this->postJson('/api/users', ['name' => '', 'username' => 'a b', 'password' => 'short', 'role_id' => 999, 'status' => 'X'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'username', 'password', 'role_id', 'status']);

        $this->postJson('/api/users', [
            'name' => 'Dup', 'username' => $this->admin->username, 'password' => 'Secret123', 'role_id' => $this->roleId('admin'), 'status' => 'ENABLED',
        ])->assertStatus(422)->assertJsonValidationErrors(['username']);
    }

    public function test_admin_cannot_lock_themself_out(): void
    {
        $id = $this->admin->id;
        $this->patchJson("/api/users/{$id}/status", ['status' => 'DISABLED'])->assertStatus(422);
        $this->putJson("/api/users/{$id}", [
            'name' => 'Me', 'username' => $this->admin->username, 'role_id' => $this->roleId('admin'), 'status' => 'ENABLED',
        ])->assertStatus(422);
        $this->deleteJson("/api/users/{$id}")->assertStatus(422);
    }

    public function test_disabled_user_token_is_rejected(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('t')->plainTextToken;

        $this->patchJson("/api/users/{$user->id}/status", ['status' => 'DISABLED'])->assertOk();
        $this->assertSame(0, $user->tokens()->count());

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/verify')->assertStatus(401);
    }

    public function test_role_assignment_rules(): void
    {
        $base = ['name' => 'X', 'password' => 'Secret123', 'status' => 'ENABLED'];

        // Every role except the Director needs a branch; a Teacher account also needs a teacher record
        $this->postJson('/api/users', $base + ['username' => 'badmin', 'role_id' => $this->roleId('manager')])
            ->assertStatus(422)->assertJsonValidationErrors(['branch_id']);
        $this->postJson('/api/users', $base + ['username' => 'teach', 'role_id' => $this->roleId('teacher')])
            ->assertStatus(422)->assertJsonValidationErrors(['teacher_id']);

        // The Director is never limited to one branch
        $branch = \App\Models\Branch::create(['branch_code' => 'B1', 'branch_name' => 'B1', 'phone' => '012345678', 'address' => 'x', 'status' => 'active']);
        $this->postJson('/api/users', $base + ['username' => 'sadmin', 'role_id' => $this->roleId('director'), 'branch_id' => $branch->id])
            ->assertStatus(201)->assertJsonPath('user.branch_id', null)->assertJsonPath('user.role.slug', 'director');
    }

    public function test_only_director_can_grant_director(): void
    {
        // A role that was given users.manage still cannot create or change the Director
        $role = \App\Models\Role::where('slug', 'admin')->first();
        $role->permissions()->attach(\App\Models\Permission::where('slug', 'users.manage')->value('id'));
        Sanctum::actingAs(User::factory()->role('admin')->create());

        $this->postJson('/api/users', [
            'name' => 'Evil', 'username' => 'evil', 'password' => 'Secret123',
            'role_id' => $this->roleId('director'), 'status' => 'ENABLED',
        ])->assertStatus(403);
        // The Director has no branch, so a branch-limited account cannot even find the Director account
        $this->patchJson("/api/users/{$this->admin->id}/status", ['status' => 'DISABLED'])->assertStatus(404);
    }

    public function test_signed_in_user_receives_permissions(): void
    {
        Sanctum::actingAs(User::factory()->role('admin')->create());
        $permissions = $this->getJson('/api/verify')->assertOk()->json('user.permissions');
        $this->assertContains('payments.create', $permissions);
        $this->assertNotContains('payments.void', $permissions);
    }
}
