<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('student_code', 30)->unique();
            // The branch where the student registered (home branch)
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete()->cascadeOnUpdate();
            $table->string('full_name', 150)->index();
            $table->string('latin_name', 150)->nullable()->index();
            $table->enum('gender', ['male', 'female']);
            $table->date('date_of_birth')->nullable();
            $table->string('phone', 20)->nullable()->index();
            $table->text('address')->nullable();
            $table->string('guardian_name', 150)->nullable();
            $table->string('guardian_relationship', 50)->nullable();
            $table->string('guardian_phone', 20)->nullable();
            $table->date('registration_date');
            $table->enum('status', ['active', 'inactive', 'graduated', 'dropped'])->default('active');
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['branch_id', 'status']);
            $table->index('registration_date');
        });

        /*
         * One student -> many enrollments; one class -> many enrollments.
         * Branch, course, level and term are reached through the class (not copied) so they can never disagree.
         * The fee fields are a price snapshot taken at enrollment time (later class fee changes do not
         * alter what this student owes). amount_paid / balance / payment_status are recalculated from
         * the payments table inside the same transaction as every payment, refund or void.
         */
        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreignId('class_id')->constrained('classes')->restrictOnDelete()->cascadeOnUpdate();
            $table->date('enrollment_date');
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('subtotal', 12, 2);
            $table->enum('discount_type', ['none', 'percent', 'amount'])->default('none');
            $table->decimal('discount_value', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('total_fee', 12, 2);
            $table->decimal('amount_paid', 12, 2)->default(0);
            $table->decimal('balance', 12, 2);
            $table->enum('payment_status', ['unpaid', 'partial', 'paid', 'refunded'])->default('unpaid');
            $table->enum('status', ['active', 'completed', 'withdrawn', 'cancelled'])->default('active');
            $table->boolean('capacity_override')->default(false);
            $table->boolean('cross_branch')->default(false);
            $table->string('override_reason', 255)->nullable();
            $table->text('note')->nullable();
            $table->foreignId('enrolled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            // 1 while the enrollment is active, NULL otherwise. The unique index below therefore allows
            // only ONE active enrollment per student per class (NULLs never collide), while keeping
            // the history of withdrawn / completed enrollments.
            $table->unsignedTinyInteger('active_flag')->nullable()
                ->virtualAs("CASE WHEN status = 'active' THEN 1 ELSE NULL END");
            $table->unique(['student_id', 'class_id', 'active_flag'], 'enrollments_one_active_per_class');

            $table->index(['class_id', 'status']);
            $table->index(['payment_status', 'status']);
            $table->index('enrollment_date');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE enrollments ADD CONSTRAINT enrollments_amounts_check CHECK (
                unit_price >= 0 AND quantity > 0 AND discount_amount >= 0 AND discount_amount <= subtotal
                AND total_fee = subtotal - discount_amount AND amount_paid >= 0 AND end_date >= start_date)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollments');
        Schema::dropIfExists('students');
    }
};
