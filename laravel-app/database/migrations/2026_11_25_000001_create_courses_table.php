<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('course_code', 30)->unique();
            $table->string('course_name', 150)->index();
            $table->text('description')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active')->index();
            $table->timestamps();
        });

        // The school's three programmes (editable later from Course Management)
        $now = now();
        DB::table('courses')->insert([
            ['course_code' => 'COMP', 'course_name' => 'Computer', 'description' => 'Computer course', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['course_code' => 'ENG', 'course_name' => 'English Language', 'description' => 'English language course', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
            ['course_code' => 'CHN', 'course_name' => 'Chinese Language', 'description' => 'Chinese language course', 'status' => 'active', 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};
