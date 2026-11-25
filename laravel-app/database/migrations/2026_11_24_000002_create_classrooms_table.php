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
        Schema::create('classrooms', function (Blueprint $table) {
            $table->id();
            // RESTRICT: a branch cannot be deleted while classrooms still belong to it
            $table->foreignId('branch_id')
                ->constrained('branches')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->string('classroom_code', 50);
            $table->string('classroom_name', 150)->index();
            $table->string('building', 100)->nullable();
            $table->string('floor', 50)->nullable();
            $table->unsignedInteger('capacity');
            $table->text('description')->nullable();
            $table->enum('status', ['available', 'occupied', 'maintenance', 'inactive'])->default('available')->index();
            $table->timestamps();

            // classroom_code is unique within the same branch
            $table->unique(['branch_id', 'classroom_code']);
        });

        // capacity must be greater than zero (enforced by MySQL 8.0.16+)
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE classrooms ADD CONSTRAINT classrooms_capacity_check CHECK (capacity > 0)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('classrooms');
    }
};
