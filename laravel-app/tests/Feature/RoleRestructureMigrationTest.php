<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * The 2026_12_11 migration converts an installation that still has the old roles
 * (super_admin, branch_admin, registrar, accountant) to Director / Manager / Admin.
 */
class RoleRestructureMigrationTest extends TestCase
{
    use RefreshDatabase;

    private function migration(): object
    {
        return require database_path('migrations/2026_12_11_000001_restructure_roles_director_manager_admin.php');
    }

    /** Put the database back into the pre-migration role layout. */
    private function legacyRoles(): array
    {
        DB::table('roles')->where('slug', 'director')->update(['slug' => 'super_admin', 'name' => 'Super Admin']);
        DB::table('roles')->where('slug', 'manager')->update(['slug' => 'branch_admin', 'name' => 'Branch Admin']);
        DB::table('roles')->where('slug', 'admin')->update(['slug' => 'registrar', 'name' => 'Registrar']);
        $accountant = DB::table('roles')->insertGetId(['slug' => 'accountant', 'name' => 'Accountant', 'created_at' => now(), 'updated_at' => now()]);

        return DB::table('roles')->pluck('id', 'slug')->all() + ['accountant' => $accountant];
    }

    private function legacyUser(int $roleId, ?int $branchId = null): User
    {
        $user = User::factory()->create();
        DB::table('users')->where('id', $user->id)->update(['role_id' => $roleId, 'branch_id' => $branchId]);

        return $user;
    }

    public function test_old_roles_are_renamed_and_accountants_merged_into_admin(): void
    {
        $branchA = Branch::create(['branch_code' => 'A', 'branch_name' => 'A', 'phone' => '012345678', 'address' => 'x', 'status' => 'active']);
        Branch::create(['branch_code' => 'B', 'branch_name' => 'B', 'phone' => '012345678', 'address' => 'x', 'status' => 'active']);
        $old = $this->legacyRoles();

        $root = $this->legacyUser($old['super_admin']);
        $branchAdmin = $this->legacyUser($old['branch_admin'], $branchA->id);
        $registrar = $this->legacyUser($old['registrar'], $branchA->id);
        $accountant = $this->legacyUser($old['accountant']);

        $this->migration()->up();

        $this->assertEqualsCanonicalizing(['director', 'manager', 'admin', 'teacher', 'staff'], Role::pluck('slug')->all());
        // Role ids are kept, so users keep their (renamed) role
        $this->assertSame('director', $root->fresh()->roleSlug());
        $this->assertSame('manager', $branchAdmin->fresh()->roleSlug());
        $this->assertSame('admin', $registrar->fresh()->roleSlug());
        $this->assertSame('admin', $accountant->fresh()->roleSlug());
        // Permissions follow the new defaults
        $this->assertTrue($accountant->fresh()->hasPermission('payments.create'));
        $this->assertTrue($accountant->fresh()->hasPermission('students.manage'));
        $this->assertFalse($accountant->fresh()->hasPermission('payments.void'));
        // With several branches an unassigned account is left without a branch (and refused)
        $this->assertTrue($accountant->fresh()->isMissingBranch());
        $this->assertFalse($root->fresh()->isMissingBranch());
    }

    public function test_unassigned_accounts_join_the_only_branch(): void
    {
        $branch = Branch::create(['branch_code' => 'A', 'branch_name' => 'A', 'phone' => '012345678', 'address' => 'x', 'status' => 'active']);
        $old = $this->legacyRoles();
        $staff = $this->legacyUser($old['staff']);
        $root = $this->legacyUser($old['super_admin']);

        $this->migration()->up();

        $this->assertSame($branch->id, $staff->fresh()->branch_id);
        $this->assertNull($root->fresh()->branch_id);
    }

    public function test_down_restores_the_old_role_names(): void
    {
        $this->migration()->down();

        $this->assertEqualsCanonicalizing(
            ['super_admin', 'branch_admin', 'registrar', 'accountant', 'teacher', 'staff'],
            Role::pluck('slug')->all()
        );
    }
}
