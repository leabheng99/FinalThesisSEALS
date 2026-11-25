<?php

use App\Support\Permissions;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Role-based access control: roles, permissions and the role <-> permission matrix.
     */
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 50)->unique();
            $table->string('name', 100);
            $table->string('description', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 100)->unique();
            $table->string('group_name', 50);
            $table->string('name', 150);
            $table->timestamps();
        });

        // A genuine many-to-many: a role has many permissions and a permission belongs to many roles
        Schema::create('permission_role', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
            $table->primary(['role_id', 'permission_id']);
        });

        $now = now();
        foreach (Permissions::ALL as $slug => [$group, $name]) {
            DB::table('permissions')->insert(['slug' => $slug, 'group_name' => $group, 'name' => $name, 'created_at' => $now, 'updated_at' => $now]);
        }
        $permissionIds = DB::table('permissions')->pluck('id', 'slug');

        foreach (Permissions::ROLES as $slug => [$name, $description, $granted]) {
            $roleId = DB::table('roles')->insertGetId(['slug' => $slug, 'name' => $name, 'description' => $description, 'created_at' => $now, 'updated_at' => $now]);
            $slugs = $granted === ['*'] ? array_keys(Permissions::ALL) : $granted;
            DB::table('permission_role')->insert(array_map(
                fn ($p) => ['role_id' => $roleId, 'permission_id' => $permissionIds[$p]],
                $slugs
            ));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
