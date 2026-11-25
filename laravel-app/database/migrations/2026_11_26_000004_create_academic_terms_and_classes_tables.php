<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Academic terms and classes.
     *
     * A class is one group of students taking one course (and optionally one level) in one branch
     * during one academic term, normally in one classroom with one teacher, e.g. "English Level 1 – Evening".
     */
    public function up(): void
    {
        Schema::create('academic_terms', function (Blueprint $table) {
            $table->id();
            $table->string('term_code', 30)->unique();
            $table->string('term_name', 100);
            $table->date('start_date');
            $table->date('end_date');
            $table->enum('status', ['active', 'inactive'])->default('active')->index();
            $table->timestamps();
        });

        Schema::create('classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('course_id')->constrained('courses')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('course_level_id')->nullable()->constrained('course_levels')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('academic_term_id')->constrained('academic_terms')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('classroom_id')->nullable()->constrained('classrooms')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('teacher_id')->nullable()->constrained('teachers')->restrictOnDelete()->cascadeOnUpdate();
            $table->string('class_code', 50);
            $table->string('class_name', 150)->index();
            $table->unsignedInteger('capacity');
            $table->decimal('fee', 12, 2);
            // "month": fee is per month (enrollment quantity = months); "course": one fee for the whole class
            $table->enum('fee_unit', ['course', 'month'])->default('course');
            $table->date('start_date');
            $table->date('end_date');
            $table->json('days')->nullable();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->text('note')->nullable();
            // open = accepting enrollments; closed = no new enrollments; completed; cancelled
            $table->enum('status', ['open', 'closed', 'completed', 'cancelled'])->default('open');
            $table->timestamps();

            $table->unique(['branch_id', 'class_code']);
            $table->index(['branch_id', 'status']);
            $table->index(['course_id', 'status']);
            $table->index(['classroom_id', 'status']);
            $table->index(['teacher_id', 'status']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE academic_terms ADD CONSTRAINT academic_terms_dates_check CHECK (end_date >= start_date)');
            DB::statement('ALTER TABLE classes ADD CONSTRAINT classes_capacity_check CHECK (capacity > 0)');
            DB::statement('ALTER TABLE classes ADD CONSTRAINT classes_fee_check CHECK (fee >= 0)');
            DB::statement('ALTER TABLE classes ADD CONSTRAINT classes_dates_check CHECK (end_date >= start_date)');
            DB::statement('ALTER TABLE classes ADD CONSTRAINT classes_time_check CHECK (start_time IS NULL OR end_time IS NULL OR end_time > start_time)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('classes');
        Schema::dropIfExists('academic_terms');
    }
};
