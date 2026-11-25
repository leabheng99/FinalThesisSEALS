<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * Payments, refunds and voids. Every operation runs in one transaction with the enrollment row
 * locked, recalculates the balance from the payments table, and (for payments) issues the invoice.
 */
class PaymentService
{
    public function __construct(
        private EnrollmentService $enrollments,
        private SequenceService $sequences,
    ) {
    }

    /**
     * @return array{0: Payment, 1: bool} the payment and whether it was newly created (false = idempotent replay)
     */
    public function pay(Enrollment $enrollment, array $data, User $user): array
    {
        if ($existing = $this->replay($enrollment, $data['idempotency_key'] ?? null)) {
            return [$existing, false];
        }

        try {
            $payment = DB::transaction(function () use ($enrollment, $data, $user) {
                $enrollment = $this->lockEnrollment($enrollment, $user);
                if ($enrollment->status === 'cancelled') {
                    throw ValidationException::withMessages(['amount' => 'This enrollment is cancelled; payments cannot be received.']);
                }

                $before = Money::toCents($enrollment->balance);
                $amount = Money::toCents($data['amount']);
                if ($before <= 0) {
                    throw ValidationException::withMessages(['amount' => 'This enrollment is already fully paid.']);
                }
                if ($amount > $before) {
                    throw ValidationException::withMessages([
                        'amount' => 'The amount cannot exceed the outstanding balance of $' . Money::fromCents($before) . '. Advance payments are not accepted.',
                    ]);
                }
                $this->assertReferenceUnused($data);

                $payment = Payment::create([
                    'enrollment_id' => $enrollment->id,
                    'type' => 'payment',
                    'payment_date' => $data['payment_date'],
                    'amount' => Money::fromCents($amount),
                    'method' => $data['method'],
                    'reference_no' => $data['reference_no'] ?? null,
                    'balance_before' => Money::fromCents($before),
                    'balance_after' => Money::fromCents($before - $amount),
                    'idempotency_key' => $data['idempotency_key'] ?? null,
                    'status' => 'completed',
                    'note' => $data['note'] ?? null,
                    'received_by' => $user->id,
                ]);

                $this->enrollments->recalculate($enrollment);
                $this->issueInvoice($payment, $enrollment, $user);

                return $payment;
            });
        } catch (QueryException $e) {
            // Two identical requests raced past the replay check: the unique key stopped the second one
            if ($e->getCode() === '23000' && ($existing = $this->replay($enrollment, $data['idempotency_key'] ?? null))) {
                return [$existing, false];
            }
            throw $e;
        }

        return [$payment, true];
    }

    public function refund(Enrollment $enrollment, array $data, User $user): Payment
    {
        return DB::transaction(function () use ($enrollment, $data, $user) {
            $enrollment = $this->lockEnrollment($enrollment, $user);
            $net = Money::toCents($enrollment->amount_paid);
            $amount = Money::toCents($data['amount']);
            if ($amount > $net) {
                throw ValidationException::withMessages([
                    'amount' => 'The refund cannot exceed the amount paid ($' . Money::fromCents($net) . ').',
                ]);
            }

            $before = Money::toCents($enrollment->balance);
            $refund = Payment::create([
                'enrollment_id' => $enrollment->id,
                'type' => 'refund',
                'payment_date' => $data['payment_date'],
                'amount' => Money::fromCents($amount),
                'method' => $data['method'],
                'reference_no' => $data['reference_no'] ?? null,
                'balance_before' => Money::fromCents($before),
                'balance_after' => Money::fromCents($before + $amount),
                'idempotency_key' => $data['idempotency_key'] ?? null,
                'status' => 'completed',
                'reason' => $data['reason'],
                'note' => $data['note'] ?? null,
                'received_by' => $user->id,
            ]);

            $this->enrollments->recalculate($enrollment);
            AuditLogger::log('refund', $refund, "Refund of \${$refund->amount} on enrollment #{$enrollment->id}: {$data['reason']}");

            return $refund;
        });
    }

    /**
     * Correct a mistaken payment or refund. The row (and its invoice) stay in history marked void.
     */
    public function void(Payment $payment, string $reason, User $user): Payment
    {
        return DB::transaction(function () use ($payment, $reason, $user) {
            $payment = Payment::lockForUpdate()->findOrFail($payment->id);
            $enrollment = $this->lockEnrollment($payment->enrollment()->firstOrFail(), $user);

            if ($payment->status === 'voided') {
                throw ValidationException::withMessages(['reason' => 'This transaction is already void.']);
            }

            $net = Money::toCents($enrollment->amount_paid);
            $amount = Money::toCents($payment->amount);
            if ($payment->type === 'payment' && $net - $amount < 0) {
                throw ValidationException::withMessages(['reason' => 'Void the refund(s) on this enrollment first: voiding this payment would leave more refunded than paid.']);
            }
            if ($payment->type === 'refund' && $net + $amount > Money::toCents($enrollment->total_fee)) {
                throw ValidationException::withMessages(['reason' => 'Voiding this refund would make the amount paid exceed the fee.']);
            }

            $payment->update([
                'status' => 'voided',
                'voided_at' => now(),
                'voided_by' => $user->id,
                'void_reason' => $reason,
            ]);
            Invoice::where('payment_id', $payment->id)->first()?->update(['status' => 'void', 'voided_at' => now()]);

            $this->enrollments->recalculate($enrollment);
            AuditLogger::log('void', $payment, "Voided {$payment->type} #{$payment->id} (\${$payment->amount}): {$reason}");

            return $payment;
        });
    }

    private function lockEnrollment(Enrollment $enrollment, User $user): Enrollment
    {
        $enrollment = Enrollment::with(['schoolClass', 'student'])->lockForUpdate()->findOrFail($enrollment->id);
        if (!$user->canAccessBranch($enrollment->schoolClass->branch_id)) {
            throw ValidationException::withMessages(['amount' => 'This enrollment belongs to another branch.']);
        }
        // Start from the true figures, not the cached ones
        return $this->enrollments->recalculate($enrollment);
    }

    private function replay(Enrollment $enrollment, ?string $key): ?Payment
    {
        if (!$key) {
            return null;
        }
        $existing = Payment::where('idempotency_key', $key)->first();
        if ($existing && $existing->enrollment_id !== $enrollment->id) {
            throw ValidationException::withMessages(['idempotency_key' => 'This request key was already used for a different enrollment.']);
        }
        return $existing;
    }

    /**
     * A bank / mobile transfer reference can only be used once (prevents recording one transfer twice).
     */
    private function assertReferenceUnused(array $data): void
    {
        if (empty($data['reference_no']) || $data['method'] === 'cash') {
            return;
        }
        $used = Payment::query()
            ->where('type', 'payment')
            ->where('status', 'completed')
            ->where('method', $data['method'])
            ->where('reference_no', $data['reference_no'])
            ->exists();
        if ($used) {
            throw ValidationException::withMessages(['reference_no' => 'A payment with this transaction reference has already been recorded.']);
        }
    }

    private function issueInvoice(Payment $payment, Enrollment $enrollment, User $user): Invoice
    {
        $enrollment->loadMissing([
            'student', 'schoolClass.branch', 'schoolClass.course', 'schoolClass.level', 'schoolClass.term',
            'schoolClass.classroom', 'schoolClass.teacher',
        ]);
        $class = $enrollment->schoolClass;
        $student = $enrollment->student;
        $settings = Setting::allValues();

        $description = $class->course->course_name
            . ($class->level ? ' – ' . $class->level->level_name : '')
            . " ({$class->class_name})";

        $invoice = Invoice::create([
            'invoice_number' => $this->sequences->nextInvoiceNumber((int) $payment->payment_date->format('Y')),
            'payment_id' => $payment->id,
            'branch_id' => $class->branch_id,
            'issue_date' => $payment->payment_date->toDateString(),
            'subtotal' => $enrollment->subtotal,
            'discount_amount' => $enrollment->discount_amount,
            'total' => $enrollment->total_fee,
            'previous_balance' => $payment->balance_before,
            'amount_paid' => $payment->amount,
            'balance_due' => $payment->balance_after,
            'currency' => 'USD',
            'exchange_rate' => (float) ($settings['exchange_rate'] ?: 4100),
            'snapshot' => [
                'school' => [
                    'name' => $settings['school_name'],
                    'name_kh' => $settings['school_name_kh'],
                    'phone' => $settings['school_phone'],
                    'email' => $settings['school_email'],
                    'address' => $settings['school_address'],
                    'note' => $settings['invoice_note'],
                    'note_en' => $settings['invoice_note_en'],
                ],
                'branch' => [
                    'code' => $class->branch->branch_code,
                    'name' => $class->branch->branch_name,
                    'phone' => $class->branch->phone,
                    'address' => $class->branch->address,
                ],
                'student' => [
                    'id' => $student->id,
                    'code' => $student->student_code,
                    'name' => $student->full_name,
                    'latin_name' => $student->latin_name,
                    'phone' => $student->phone ?: $student->guardian_phone,
                    'address' => $student->address,
                    'registration_date' => $student->registration_date?->toDateString(),
                ],
                'class' => [
                    'code' => $class->class_code,
                    'name' => $class->class_name,
                    'course' => $class->course->course_name,
                    'level' => $class->level?->level_name,
                    'term' => $class->term?->term_name,
                    'classroom' => $class->classroom?->classroom_name,
                    'teacher' => $class->teacher?->full_name,
                    'study_time' => $class->study_time,
                    'days' => $class->days,
                ],
                'enrollment' => [
                    'id' => $enrollment->id,
                    'enrollment_date' => $enrollment->enrollment_date->toDateString(),
                    'start_date' => $enrollment->start_date->toDateString(),
                    'end_date' => $enrollment->end_date->toDateString(),
                    'discount_type' => $enrollment->discount_type,
                    'discount_value' => $enrollment->discount_value,
                ],
                'payment' => [
                    'method' => $payment->method,
                    'reference_no' => $payment->reference_no,
                    'received_by' => $user->name,
                ],
            ],
            'status' => 'issued',
            'issued_by' => $user->id,
        ]);

        $invoice->items()->create([
            'description' => $description,
            'quantity' => $enrollment->quantity,
            'unit_label' => $class->fee_unit === 'month' ? 'month' : 'course',
            'unit_price' => $enrollment->unit_price,
            'amount' => $enrollment->subtotal,
            'sort_order' => 1,
        ]);

        $invoice->setRelation('payment', $payment);
        if (!$invoice->isConsistent()) {
            // Never commit an invoice whose figures disagree (the transaction is rolled back)
            throw new LogicException("Invoice {$invoice->invoice_number} totals do not match its payment and lines.");
        }

        return $invoice;
    }
}
