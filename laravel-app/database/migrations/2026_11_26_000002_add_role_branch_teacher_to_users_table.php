<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Replace the two-level ADMIN/USER flag with a real role, plus optional branch / teacher links.
     * Existing ADMIN accounts become Super Admin, existing USER accounts become Staff (view only),
     * which keeps exactly the access they had before.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('role_id')->nullable()->after('password')->constrained('roles')->restrictOnDelete();
            // RESTRICT: a branch cannot be deleted while users are assigned to it. (Setting it to NULL
            // would silently turn a branch-limited account into an all-branches account.)
            $table->foreignId('branch_id')->nullable()->after('role_id')->constrained('branches')->restrictOnDelete();
            // A teacher account loses its teacher link (and therefore sees no classes) if the teacher is deleted
            $table->foreignId('teacher_id')->nullable()->after('branch_id')->constrained('teachers')->nullOnDelete();
        });

        $roles = DB::table('roles')->pluck('id', 'slug');
        // On a fresh install the roles migration already seeds the renamed role ("director", see 2026_12_11_000001)
        DB::table('users')->where('level', 'ADMIN')->update(['role_id' => $roles['super_admin'] ?? $roles['director']]);
        DB::table('users')->where('level', '!=', 'ADMIN')->update(['role_id' => $roles['staff']]);

        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['level']);
            $table->dropColumn('level');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('level', ['ADMIN', 'USER'])->default('USER')->index();
        });

        $superAdmin = DB::table('roles')->whereIn('slug', ['super_admin', 'director'])->value('id');
        DB::table('users')->where('role_id', $superAdmin)->update(['level' => 'ADMIN']);

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('teacher_id');
            $table->dropConstrainedForeignId('branch_id');
            $table->dropConstrainedForeignId('role_id');
        });
    }
};
