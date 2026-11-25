<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Branch manager; course category, duration and standard fee; course levels.
     */
    public function up(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->string('manager_name', 150)->nullable()->after('branch_name');
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->enum('category', ['language', 'computer', 'other'])->default('other')->after('course_name')->index();
            $table->unsignedSmallInteger('duration_months')->nullable()->after('description');
            $table->decimal('fee', 12, 2)->default(0)->after('duration_months');
        });

        DB::table('courses')->whereIn('course_code', ['ENG', 'CHN'])->update(['category' => 'language']);
        DB::table('courses')->where('course_code', 'COMP')->update(['category' => 'computer']);

        // One course -> many levels (e.g. English Level 1, Level 2 ...)
        Schema::create('course_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('level_name', 100);
            $table->unsignedSmallInteger('sort_order')->default(0);
            // NULL = use the course fee / duration
            $table->decimal('fee', 12, 2)->nullable();
            $table->unsignedSmallInteger('duration_months')->nullable();
            $table->text('description')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();

            $table->unique(['course_id', 'level_name']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE courses ADD CONSTRAINT courses_fee_check CHECK (fee >= 0)');
            DB::statement('ALTER TABLE course_levels ADD CONSTRAINT course_levels_fee_check CHECK (fee IS NULL OR fee >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('course_levels');
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE courses DROP CHECK courses_fee_check');
        }
        Schema::table('courses', function (Blueprint $table) {
            $table->dropIndex(['category']);
            $table->dropColumn(['category', 'duration_months', 'fee']);
        });
        Schema::table('branches', function (Blueprint $table) {
            $table->dropColumn('manager_name');
        });
    }
};
