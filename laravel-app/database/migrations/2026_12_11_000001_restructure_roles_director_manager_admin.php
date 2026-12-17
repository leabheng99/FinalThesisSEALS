<?php

use App\Support\Permissions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Multi-branch role structure: one Director over all branches, one Manager and Admin staff per branch.
 *
 *   super_admin  -> director   (all branches, every permission)
 *   branch_admin -> manager    (one branch)
 *   registrar    -> admin      (one branch; accountant users are merged into it)
 *   teacher, staff             (kept; now also limited to one branch)
 *
 * Role ids are kept, so every user keeps their role. The permission sets of the built-in roles are
 * reset to the defaults in App\Support\Permissions::ROLES.
 *
 * Non-Director users without a branch would otherwise see every branch. When the school has exactly
 * one branch they are assigned to it; otherwise they are left without a branch and are refused
 * until the Director assigns one (see User::isMissingBranch()).
 */
return new class extends Migration
{
    /** old slug => new slug */
    private const RENAMES = [
        'super_admin' => Permissions::DIRECTOR,
        'branch_admin' => Permissions::MANAGER,
        'registrar' => Permissions::ADMIN,
    ];

    public function up(): void
    {
        DB::transaction(function () {
            $roles = DB::table('roles')->pluck('id', 'slug');

            // Accountant users join the Admin role (Admin now registers students AND records payments)
            if (isset($roles['accountant'])) {
                if (!isset($roles['registrar']) && !isset($roles[Permissions::ADMIN])) {
                    DB::table('roles')->where('id', $roles['accountant'])->update(['slug' => 'registrar']);
                    $roles['registrar'] = $roles['accountant'];
                } else {
                    $target = $roles['registrar'] ?? $roles[Permissions::ADMIN];
                    DB::table('users')->where('role_id', $roles['accountant'])->update(['role_id' => $target]);
                    DB::table('permission_role')->where('role_id', $roles['accountant'])->delete();
                    DB::table('roles')->where('id', $roles['accountant'])->delete();
                }
            }

            foreach (self::RENAMES as $old => $new) {
                if (isset($roles[$old]) && !isset($roles[$new])) {
                    DB::table('roles')->where('id', $roles[$old])->update(['slug' => $new]);
                }
            }

            $this->syncBuiltInRoles();

            // Close the "no branch = all branches" gap for existing accounts where it can be done safely
            $directorId = DB::table('roles')->where('slug', Permissions::DIRECTOR)->value('id');
            $branchIds = DB::table('branches')->pluck('id');
            if ($branchIds->count() === 1) {
                DB::table('users')->whereNull('branch_id')->where('role_id', '!=', $directorId)
                    ->update(['branch_id' => $branchIds->first()]);
            }
            // The Director is never limited to one branch
            DB::table('users')->where('role_id', $directorId)->update(['branch_id' => null]);
        });
    }

    public function down(): void
    {
        DB::transaction(function () {
            foreach (array_flip(self::RENAMES) as $new => $old) {
                DB::table('roles')->where('slug', $new)->update(['slug' => $old]);
            }
            $now = now();
            $old = [
                'super_admin' => ['Super Admin', 'Full system access.'],
                'branch_admin' => ['Branch Admin', 'Manages the assigned branch: classrooms, classes, students, payments and reports.'],
                'registrar' => ['Registrar', 'Registers students and manages enrollments.'],
            ];
            foreach ($old as $slug => [$name, $description]) {
                DB::table('roles')->where('slug', $slug)->update(['name' => $name, 'description' => $description, 'updated_at' => $now]);
            }
            if (!DB::table('roles')->where('slug', 'accountant')->exists()) {
                $id = DB::table('roles')->insertGetId([
                    'slug' => 'accountant', 'name' => 'Accountant',
                    'description' => 'Receives payments, issues invoices and views financial reports.',
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                $permissionIds = DB::table('permissions')->pluck('id', 'slug');
                $granted = ['classes.view', 'students.view', 'enrollments.view', 'payments.view', 'payments.create',
                    'payments.void', 'payments.refund', 'reports.financial'];
                DB::table('permission_role')->insert(array_map(
                    fn ($p) => ['role_id' => $id, 'permission_id' => $permissionIds[$p]],
                    array_values(array_filter($granted, fn ($p) => isset($permissionIds[$p])))
                ));
            }
        });
    }

    /**
     * Create missing built-in roles and reset name, description and permissions of all of them.
     */
    private function syncBuiltInRoles(): void
    {
        $now = now();
        $permissionIds = DB::table('permissions')->pluck('id', 'slug');

        foreach (Permissions::ROLES as $slug => [$name, $description, $granted]) {
            $roleId = DB::table('roles')->where('slug', $slug)->value('id');
            if ($roleId) {
                DB::table('roles')->where('id', $roleId)->update(['name' => $name, 'description' => $description, 'updated_at' => $now]);
            } else {
                $roleId = DB::table('roles')->insertGetId(['slug' => $slug, 'name' => $name, 'description' => $description, 'created_at' => $now, 'updated_at' => $now]);
            }

            $slugs = $granted === ['*'] ? array_keys(Permissions::ALL) : $granted;
            DB::table('permission_role')->where('role_id', $roleId)->delete();
            DB::table('permission_role')->insert(array_map(
                fn ($p) => ['role_id' => $roleId, 'permission_id' => $permissionIds[$p]],
                array_values(array_filter($slugs, fn ($p) => isset($permissionIds[$p])))
            ));
        }
    }
};
