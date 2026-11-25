<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Teaching schedule: which teacher teaches which course, in which classroom,
     * on which weekdays, from what time to what time.
     */
    public function up(): void
    {
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            // RESTRICT: a course / teacher / classroom cannot be deleted while it is scheduled
            $table->foreignId('course_id')->constrained('courses')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('teacher_id')->constrained('teachers')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('classroom_id')->constrained('classrooms')->restrictOnDelete()->cascadeOnUpdate();
            // ISO weekdays: 1 = Monday ... 7 = Sunday, e.g. [1,2,3,4,5]
            $table->json('days');
            $table->time('start_time');
            $table->time('end_time');
            $table->text('note')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active')->index();
            $table->timestamps();

            $table->index(['classroom_id', 'status', 'start_time']);
            $table->index(['teacher_id', 'status', 'start_time']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE schedules ADD CONSTRAINT schedules_time_check CHECK (end_time > start_time)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('schedules');
    }
};
