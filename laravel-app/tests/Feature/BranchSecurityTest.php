<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Classroom;
use App\Models\Schedule;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\SchoolFixtures;
use Tests\TestCase;

/**
 * Multi-branch access control: the Director sees every branch; Managers, Admins and other staff only
 * their own branch, whatever branch_id or record id they put in the URL or request body.
 */
class BranchSecurityTest extends TestCase
{
    use RefreshDatabase, SchoolFixtures;

    private Branch $branchA;
    private Branch $branchB;
    private Classroom $roomA;
    private Classroom $roomB;
    private Schedule $sessionA;
    private Schedule $sessionB;
    private Student $studentA;
    private Student $studentB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->branchA = $this->makeBranch('BR-A');
        $this->branchB = $this->makeBranch('BR-B');
        $this->roomA = $this->makeClassroom($this->branchA, 'A101');
        $this->roomB = $this->makeClassroom($this->branchB, 'B101');
        $teacher = $this->makeTeacher();
        $session = fn (Classroom $room, string $start) => Schedule::create([
            'course_id' => $this->course()->id, 'teacher_id' => $teacher->id, 'classroom_id' => $room->id,
            'days' => [1, 2, 3, 4, 5, 6, 7], 'start_time' => $start, 'end_time' => date('H:i', strtotime($start) + 3600), 'status' => 'active',
        ]);
        $this->sessionA = $session($this->roomA, '08:00');
        $this->sessionB = $session($this->roomB, '10:00');
        $this->studentA = $this->makeStudent($this->branchA, 'Student A');
        $this->studentB = $this->makeStudent($this->branchB, 'Student B');
    }

    private function actAs(string $role, ?Branch $branch = null): User
    {
        $user = User::factory()->role($role, $branch?->id)->create();
        Sanctum::actingAs($user);

        return $user;
    }

    public function test_account_without_branch_is_refused(): void
    {
        $user = User::factory()->role('manager')->withoutBranch()->create(['username' => 'nobranch', 'password' => 'Secret123']);

        $this->postJson('/api/signin', ['username' => 'nobranch', 'password' => 'Secret123'])
            ->assertStatus(422)->assertJsonValidationErrors(['username']);

        // An existing token (e.g. issued before the branch was removed) is refused as well
        Sanctum::actingAs($user);
        $this->getJson('/api/verify')->assertStatus(403);
        $this->getJson('/api/students')->assertStatus(403);
    }

    public function test_branch_scope_never_widens_for_missing_branch(): void
    {
        $user = User::factory()->role('manager')->withoutBranch()->create();

        $this->assertSame(User::NO_BRANCH, $user->branchScope());
        $this->assertFalse($user->canAccessBranch($this->branchA->id));
        $this->assertFalse($user->canAccessBranch(null));
        $this->assertSame(0, Student::query()->visibleTo($user)->count());
    }

    public function test_director_sees_every_branch(): void
    {
        $this->actAs('director');

        $this->getJson('/api/branches')->assertOk()->assertJsonPath('meta.total', 2);
        $this->getJson('/api/classrooms')->assertOk()->assertJsonPath('meta.total', 2);
        $this->getJson('/api/schedules')->assertOk()->assertJsonPath('meta.total', 2);
        $this->getJson("/api/branches/{$this->branchB->id}")->assertOk();
        $this->getJson("/api/students/{$this->studentB->id}")->assertOk();
        // ... and can still narrow down to one branch
        $this->getJson("/api/classrooms?branch_id={$this->branchB->id}")->assertOk()->assertJsonPath('meta.total', 1);

        $summary = $this->getJson('/api/dashboard')->assertOk()->json('summary');
        $this->assertSame(2, $summary['branches']['total']);
        $this->assertSame(2, $summary['classrooms']['total']);
        $this->assertSame(2, $summary['schedules']['active']);
        $this->assertSame(2, $summary['students']['total']);
    }

    public function test_manager_only_sees_own_branch_structure(): void
    {
        $this->actAs('manager', $this->branchA);

        $this->getJson('/api/branches')->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonPath('branches.0.id', $this->branchA->id);
        $this->assertSame([$this->branchA->id], array_column($this->getJson('/api/branches/options')->json('branches'), 'id'));
        $this->getJson("/api/branches/{$this->branchB->id}")->assertNotFound();

        // Asking for the other branch in the query string still returns only the own branch
        $this->assertSame([$this->roomA->id], array_column($this->getJson("/api/classrooms?branch_id={$this->branchB->id}")->assertOk()->json('classrooms'), 'id'));
        $this->assertSame([$this->roomA->id], array_column($this->getJson('/api/classrooms/options')->json('classrooms'), 'id'));
        $this->getJson("/api/classrooms/{$this->roomB->id}")->assertNotFound();

        $this->assertSame([$this->sessionA->id], array_column($this->getJson("/api/schedules?branch_id={$this->branchB->id}")->assertOk()->json('schedules'), 'id'));
        $this->assertSame([$this->sessionA->id], array_column($this->getJson('/api/schedules/timetable')->json('schedules'), 'id'));
        $this->getJson("/api/schedules/{$this->sessionB->id}")->assertNotFound();
    }

    public function test_manager_cannot_change_another_branch_by_id(): void
    {
        $this->actAs('manager', $this->branchA);

        $this->putJson("/api/classrooms/{$this->roomB->id}", [
            'branch_id' => $this->branchA->id, 'classroom_code' => 'X1', 'classroom_name' => 'Stolen', 'capacity' => 10, 'status' => 'available',
        ])->assertStatus(403);
        $this->deleteJson("/api/classrooms/{$this->roomB->id}")->assertStatus(403);
        $this->deleteJson("/api/schedules/{$this->sessionB->id}")->assertStatus(403);
        // Moving a session into another branch's classroom is refused too
        $this->putJson("/api/schedules/{$this->sessionA->id}", [
            'course_id' => $this->course()->id, 'teacher_id' => $this->sessionA->teacher_id, 'classroom_id' => $this->roomB->id,
            'days' => [1], 'start_time' => '13:00', 'end_time' => '14:00', 'status' => 'active',
        ])->assertStatus(403);

        $this->getJson("/api/students/{$this->studentB->id}")->assertNotFound();
        $this->getJson("/api/students?branch_id={$this->branchB->id}")->assertOk()->assertJsonPath('meta.total', 1)
            ->assertJsonPath('students.0.id', $this->studentA->id);
        $this->postJson('/api/students', [
            'branch_id' => $this->branchB->id, 'full_name' => 'Intruder', 'gender' => 'male',
            'phone' => '012 345 678', 'registration_date' => now()->toDateString(),
        ])->assertStatus(403);
    }

    public function test_manager_dashboard_is_limited_to_own_branch(): void
    {
        $this->actAs('manager', $this->branchA);

        $summary = $this->getJson('/api/dashboard')->assertOk()->json('summary');
        $this->assertSame(1, $summary['branches']['total']);
        $this->assertSame(1, $summary['classrooms']['total']);
        $this->assertSame(1, $summary['schedules']['active']);
        $this->assertSame(1, $summary['students']['total']);
        $this->assertSame([$this->sessionA->id], array_column($summary['today'], 'id'));
        $this->assertArrayNotHasKey('users', $summary);
    }

    public function test_admin_role_is_limited_like_manager_and_cannot_manage_structure(): void
    {
        $this->actAs('admin', $this->branchA);

        $this->getJson("/api/students/{$this->studentB->id}")->assertNotFound();
        $this->getJson('/api/branches')->assertOk()->assertJsonPath('meta.total', 1);
        $this->postJson('/api/classrooms', [
            'branch_id' => $this->branchA->id, 'classroom_code' => 'A102', 'classroom_name' => 'New', 'capacity' => 10, 'status' => 'available',
        ])->assertStatus(403);
        $this->getJson('/api/users')->assertStatus(403);
        $this->getJson('/api/audit-logs')->assertStatus(403);
    }

    public function test_branch_user_with_users_permission_stays_in_own_branch(): void
    {
        $role = \App\Models\Role::where('slug', 'manager')->first();
        $role->permissions()->attach(\App\Models\Permission::where('slug', 'users.manage')->value('id'));
        $this->actAs('manager', $this->branchA);
        $other = User::factory()->role('admin', $this->branchB->id)->create();

        $this->assertNotContains($other->id, array_column($this->getJson('/api/users')->assertOk()->json('users'), 'id'));
        $this->getJson("/api/users/{$other->id}")->assertNotFound();
        $this->postJson('/api/users', [
            'name' => 'X', 'username' => 'xadmin', 'password' => 'Secret123',
            'role_id' => $this->roleId('admin'), 'branch_id' => $this->branchB->id, 'status' => 'ENABLED',
        ])->assertStatus(403);
    }

    public function test_every_role_except_director_requires_a_branch(): void
    {
        $this->actAs('director');
        $base = ['name' => 'X', 'password' => 'Secret123', 'status' => 'ENABLED'];

        foreach (['manager', 'admin', 'staff'] as $slug) {
            $this->postJson('/api/users', $base + ['username' => "u{$slug}", 'role_id' => $this->roleId($slug)])
                ->assertStatus(422)->assertJsonValidationErrors(['branch_id']);
        }
        $this->postJson('/api/users', $base + ['username' => 'mgr', 'role_id' => $this->roleId('manager'), 'branch_id' => $this->branchA->id])
            ->assertStatus(201)->assertJsonPath('user.branch_id', $this->branchA->id);
    }
}
