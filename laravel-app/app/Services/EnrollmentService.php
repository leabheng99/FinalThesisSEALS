<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\Payment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Enrolling a student into a class. The class row is locked for the whole check-and-insert so two
 * registrars can never both take the last seat.
 */
class EnrollmentService
{
    /**
     * @param array{student_id:int, class_id:int, branch_id?:int|null, course_id?:int|null, enrollment_date:string,
     *              quantity?:int|null, discount_type?:string, discount_value?:float|null, note?:string|null,
     *              override_capacity?:bool, override_reason?:string|null, allow_cross_branch?:bool} $data
     */
    public function enroll(array $data, User $user): Enrollment
    {
        try {
            return DB::transaction(function () use ($data, $user) {
                $class = SchoolClass::with(['classroom', 'term', 'course', 'level'])->lockForUpdate()->findOrFail($data['class_id']);
                $student = Student::lockForUpdate()->findOrFail($data['student_id']);

                $flags = $this->assertCanEnroll($student, $class, $data, $user);
                $fees = $this->calculateFees($class, $data);

                $enrollment = Enrollment::create([
                    'student_id' => $student->id,
                    'class_id' => $class->id,
                    'enrollment_date' => $data['enrollment_date'],
                    'start_date' => max($class->start_date->toDateString(), $data['enrollment_date']),
                    'end_date' => $class->end_date->toDateString(),
                    ...$fees,
                    'amount_paid' => 0,
                    'balance' => $fees['total_fee'],
                    'payment_status' => Money::toCents($fees['total_fee']) === 0 ? 'paid' : 'unpaid',
                    'status' => 'active',
                    'capacity_override' => $flags['capacity_override'],
                    'cross_branch' => $flags['cross_branch'],
                    'override_reason' => $flags['capacity_override'] ? ($data['override_reason'] ?? null) : null,
                    'note' => $data['note'] ?? null,
                    'enrolled_by' => $user->id,
                ]);

                if ($flags['capacity_override']) {
                    AuditLogger::log('capacity_override', $enrollment, "Enrolled {$student->student_code} into FULL class {$class->class_code}: " . ($data['override_reason'] ?? ''));
                }

                return $enrollment;
            });
        } catch (QueryException $e) {
            // Unique index safety net (student_id, class_id, active_flag)
            if ($e->getCode() === '23000') {
                throw ValidationException::withMessages(['class_id' => 'This student is already actively enrolled in this class.']);
            }
            throw $e;
        }
    }

    /**
     * Change fees/discount/quantity. Allowed only while no payment has been recorded: afterwards the
     * printed invoices would no longer match the enrollment.
     */
    public function updateFees(Enrollment $enrollment, array $data): Enrollment
    {
        return DB::transaction(function () use ($enrollment, $data) {
            $enrollment = Enrollment::lockForUpdate()->findOrFail($enrollment->id);
            $class = SchoolClass::findOrFail($enrollment->class_id);

            $feesChanged = isset($data['quantity']) || isset($data['discount_type']);
            if ($feesChanged && $enrollment->payments()->where('status', 'completed')->exists()) {
                throw ValidationException::withMessages([
                    'discount_value' => 'Fees cannot be changed after a payment has been recorded. Void the payment(s) first.',
                ]);
            }

            if ($feesChanged) {
                $enrollment->fill($this->calculateFees($class, array_merge([
                    'quantity' => $enrollment->quantity,
                    'discount_type' => $enrollment->discount_type,
                    'discount_value' => $enrollment->discount_value,
                    'unit_price' => $enrollment->unit_price,
                ], $data)));
            }
            if (array_key_exists('note', $data)) {
                $enrollment->note = $data['note'];
            }
            $enrollment->save();

            return $this->recalculate($enrollment);
        });
    }

    public function changeStatus(Enrollment $enrollment, string $status, User $user, array $options = []): Enrollment
    {
        try {
            return DB::transaction(function () use ($enrollment, $status, $user, $options) {
                $enrollment = Enrollment::lockForUpdate()->findOrFail($enrollment->id);
                if ($enrollment->status === $status) {
                    return $enrollment;
                }

                if ($status === 'active') {
                    // Re-activating takes a seat again: same checks as a new enrollment
                    $class = SchoolClass::with(['classroom', 'term', 'course'])->lockForUpdate()->findOrFail($enrollment->class_id);
                    if (!$class->isOpen()) {
                        throw ValidationException::withMessages(['status' => "Class {$class->class_code} is {$class->status}; the enrollment cannot be re-activated."]);
                    }
                    if ($this->hasActiveEnrollment($enrollment->student_id, $class->id, $enrollment->id)) {
                        throw ValidationException::withMessages(['status' => 'This student already has another active enrollment in this class.']);
                    }
                    $this->assertSeatAvailable($class, $user, $options, 'status');
                }

                $enrollment->status = $status;
                $enrollment->save();

                return $enrollment;
            });
        } catch (QueryException $e) {
            if ($e->getCode() === '23000') {
                throw ValidationException::withMessages(['status' => 'This student already has another active enrollment in this class.']);
            }
            throw $e;
        }
    }

    /**
     * Recompute amount paid, balance and payment status from the payments table.
     * Call inside the transaction that changed the payments, with the enrollment row locked.
     */
    public function recalculate(Enrollment $enrollment): Enrollment
    {
        $sums = Payment::query()
            ->where('enrollment_id', $enrollment->id)
            ->where('status', 'completed')
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'payment' THEN amount ELSE 0 END), 0) AS paid")
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'refund' THEN amount ELSE 0 END), 0) AS refunded")
            ->first();

        $paid = Money::toCents($sums->paid);
        $refunded = Money::toCents($sums->refunded);
        $net = $paid - $refunded;
        $total = Money::toCents($enrollment->total_fee);

        $enrollment->amount_paid = Money::fromCents($net);
        $enrollment->balance = Money::fromCents($total - $net);
        $enrollment->payment_status = match (true) {
            $refunded > 0 && $net === 0 => 'refunded',
            $total === 0 || $net >= $total => 'paid',
            $net > 0 => 'partial',
            default => 'unpaid',
        };
        $enrollment->save();

        return $enrollment;
    }

    /**
     * @return array{capacity_override: bool, cross_branch: bool}
     */
    private function assertCanEnroll(Student $student, SchoolClass $class, array $data, User $user): array
    {
        $errors = [];

        if (!$user->canAccessBranch($class->branch_id)) {
            throw ValidationException::withMessages(['class_id' => 'You can only enroll students into classes of your own branch.']);
        }
        if (!$user->canAccessBranch($student->branch_id) && !$user->hasPermission('enrollments.cross_branch')) {
            throw ValidationException::withMessages(['student_id' => 'This student belongs to another branch.']);
        }
        if (!$student->isActive()) {
            $errors['student_id'] = "Student {$student->student_code} is {$student->status} and cannot be enrolled.";
        }

        // The class must match the branch / course chosen on the form
        if (!empty($data['branch_id']) && (int) $data['branch_id'] !== $class->branch_id) {
            $errors['class_id'] = 'The selected class does not belong to the selected branch.';
        }
        if (!empty($data['course_id']) && (int) $data['course_id'] !== $class->course_id) {
            $errors['class_id'] = 'The selected class does not belong to the selected course.';
        }

        if (!$class->isOpen()) {
            $errors['class_id'] = "Class {$class->class_code} is {$class->status} and does not accept enrollments.";
        } elseif (!$class->term?->isActive()) {
            $errors['class_id'] = "The academic term of class {$class->class_code} is inactive.";
        } elseif (!$class->course?->isActive()) {
            $errors['class_id'] = "The course {$class->course?->course_name} is inactive.";
        }

        if ($data['enrollment_date'] > $class->end_date->toDateString()) {
            $errors['enrollment_date'] = "The enrollment date cannot be after the class end date ({$class->end_date->toDateString()}).";
        }

        // Cross-branch: a student is normally enrolled only in classes of their own branch
        $crossBranch = $student->branch_id !== $class->branch_id;
        if ($crossBranch) {
            if (empty($data['allow_cross_branch'])) {
                $errors['class_id'] = 'This class belongs to a different branch than the student. Tick "allow another branch" to confirm.';
            } elseif (!$user->hasPermission('enrollments.cross_branch')) {
                $errors['class_id'] = 'You are not authorized to enroll a student into a class of another branch.';
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        if ($this->hasActiveEnrollment($student->id, $class->id)) {
            throw ValidationException::withMessages(['class_id' => 'This student is already actively enrolled in this class.']);
        }

        $override = $this->assertSeatAvailable($class, $user, $data, 'class_id');

        return ['capacity_override' => $override, 'cross_branch' => $crossBranch];
    }

    /**
     * @return bool true when the class is full and an authorized override was used
     */
    private function assertSeatAvailable(SchoolClass $class, User $user, array $options, string $field): bool
    {
        $enrolled = $class->activeEnrollmentCount();
        $capacity = $class->effectiveCapacity();
        if ($enrolled < $capacity) {
            return false;
        }

        if (empty($options['override_capacity'])) {
            throw ValidationException::withMessages([
                $field => "Class {$class->class_code} is FULL ({$enrolled}/{$capacity} students). Increase the capacity or use an approved override.",
            ]);
        }
        if (!$user->hasPermission('enrollments.override_capacity')) {
            throw ValidationException::withMessages([$field => 'You are not authorized to enroll into a full class.']);
        }
        if (mb_strlen(trim($options['override_reason'] ?? '')) < 5) {
            throw ValidationException::withMessages(['override_reason' => 'A reason (at least 5 characters) is required to enroll into a full class.']);
        }
        return true;
    }

    private function hasActiveEnrollment(int $studentId, int $classId, ?int $ignoreId = null): bool
    {
        return Enrollment::query()
            ->where('student_id', $studentId)
            ->where('class_id', $classId)
            ->where('status', 'active')
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists();
    }

    /**
     * unit price × quantity − discount, in exact cents.
     *
     * @return array<string, mixed>
     */
    private function calculateFees(SchoolClass $class, array $data): array
    {
        $quantity = $class->fee_unit === 'month' ? (int) ($data['quantity'] ?? 1) : 1;
        if ($quantity < 1 || $quantity > 60) {
            throw ValidationException::withMessages(['quantity' => 'The number of months must be between 1 and 60.']);
        }

        $unit = Money::toCents($data['unit_price'] ?? $class->fee);
        $subtotal = $unit * $quantity;

        $type = $data['discount_type'] ?? 'none';
        $value = (float) ($data['discount_value'] ?? 0);
        $discount = match ($type) {
            'percent' => Money::percentOf($subtotal, $value),
            'amount' => Money::toCents($value),
            default => 0,
        };
        if ($type === 'percent' && ($value < 0 || $value > 100)) {
            throw ValidationException::withMessages(['discount_value' => 'The discount percentage must be between 0 and 100.']);
        }
        if ($discount < 0 || $discount > $subtotal) {
            throw ValidationException::withMessages(['discount_value' => 'The discount cannot be greater than the fee (' . Money::fromCents($subtotal) . ').']);
        }

        return [
            'quantity' => $quantity,
            'unit_price' => Money::fromCents($unit),
            'subtotal' => Money::fromCents($subtotal),
            'discount_type' => $type,
            'discount_value' => $type === 'none' ? '0.00' : Money::fromCents(Money::toCents($value)),
            'discount_amount' => Money::fromCents($discount),
            'total_fee' => Money::fromCents($subtotal - $discount),
        ];
    }
}
