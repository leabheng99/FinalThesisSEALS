<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use LogicException;
use Tests\Concerns\SchoolFixtures;
use Tests\TestCase;

class PaymentInvoiceTest extends TestCase
{
    use RefreshDatabase, SchoolFixtures;

    private User $cashier;
    private int $enrollmentId;

    protected function setUp(): void
    {
        parent::setUp();
        Sanctum::actingAs(User::factory()->admin()->create());
        Setting::whereKey('exchange_rate')->update(['value' => '4070']);

        $branch = $this->makeBranch();
        $class = $this->makeClass($branch, $this->makeTerm(), ['class_name' => 'Advance Excel', 'course_id' => $this->course('COMP')->id]);
        $student = $this->makeStudent($branch, 'ប៊ុលហឿង ឫទ្ធី');
        // 2 months × $22.50 = $45.00
        $this->enrollmentId = $this->enroll($student->id, $class->id, ['quantity' => 2])->assertStatus(201)->json('enrollment.id');

        $this->cashier = User::factory()->role('manager')->create();
        Sanctum::actingAs($this->cashier);
    }

    private function pay(float $amount, array $overrides = [])
    {
        return $this->postJson("/api/enrollments/{$this->enrollmentId}/payments", array_merge([
            'amount' => $amount,
            'method' => 'cash',
            'payment_date' => now()->toDateString(),
            'idempotency_key' => 'k-' . uniqid('', true),
        ], $overrides));
    }

    public function test_dashboard_chart_data_by_month_and_course(): void
    {
        $this->pay(20)->assertStatus(201);
        $this->pay(5, ['payment_date' => now()->subMonth()->startOfMonth()->toDateString()])->assertStatus(201);

        Sanctum::actingAs(User::factory()->admin()->create());
        $summary = $this->getJson('/api/dashboard')->assertOk()->json('summary');

        // Six months, oldest first, ending with the current month
        $this->assertCount(6, $summary['finance']['by_month']);
        $this->assertSame(now()->format('Y-m'), end($summary['finance']['by_month'])['month']);
        $this->assertEquals(20, $summary['finance']['by_month'][5]['total']);
        $this->assertEquals(5, $summary['finance']['by_month'][4]['total']);
        $this->assertSame(1, $summary['students']['by_month'][5]['total']);
        $this->assertSame([['id' => $summary['students']['by_course'][0]['id'], 'course_name' => $summary['students']['by_course'][0]['course_name'], 'total' => 1]], $summary['students']['by_course']);
    }

    public function test_full_payment_issues_a_consistent_invoice(): void
    {
        $invoiceId = $this->pay(45)
            ->assertStatus(201)
            ->assertJsonPath('payment.balance_before', 45)
            ->assertJsonPath('payment.balance_after', 0)
            ->assertJsonPath('payment.enrollment.payment_status', 'paid')
            ->json('payment.invoice.id');

        $response = $this->getJson("/api/invoices/{$invoiceId}")
            ->assertOk()
            ->assertJsonPath('is_consistent', true)
            ->assertJsonPath('invoice.total', 45)
            ->assertJsonPath('invoice.amount_paid', 45)
            ->assertJsonPath('invoice.previous_balance', 45)
            ->assertJsonPath('invoice.balance_due', 0)
            ->assertJsonPath('invoice.exchange_rate', 4070)
            ->assertJsonPath('invoice.items.0.quantity', 2)
            ->assertJsonPath('invoice.items.0.unit_price', 22.5)
            ->assertJsonPath('invoice.snapshot.student.name', 'ប៊ុលហឿង ឫទ្ធី')
            ->assertJsonPath('invoice.snapshot.class.study_time', '17:30–19:30');

        $this->assertMatchesRegularExpression('/^INV-\d{4}-000001$/', $response->json('invoice.invoice_number'));
    }

    public function test_partial_payments_update_balance_and_status(): void
    {
        $this->pay(20)->assertStatus(201)->assertJsonPath('payment.enrollment.payment_status', 'partial');
        $second = $this->pay(25)->assertStatus(201)->assertJsonPath('payment.balance_before', 25)->assertJsonPath('payment.balance_after', 0);

        $this->assertSame('paid', Enrollment::find($this->enrollmentId)->payment_status);
        // Invoice numbers are unique and sequential
        $this->assertSame(2, Invoice::distinct()->count('invoice_number'));
        $this->assertStringEndsWith('000002', $second->json('payment.invoice.invoice_number'));
    }

    public function test_payment_validation(): void
    {
        $this->postJson("/api/enrollments/{$this->enrollmentId}/payments", [])
            ->assertStatus(422)->assertJsonValidationErrors(['amount', 'method', 'payment_date', 'idempotency_key']);

        $this->pay(0)->assertStatus(422)->assertJsonValidationErrors(['amount']);
        $this->pay(-5)->assertStatus(422)->assertJsonValidationErrors(['amount']);
        $this->pay(10.555)->assertStatus(422)->assertJsonValidationErrors(['amount']);
        $this->pay(10, ['method' => 'bitcoin'])->assertStatus(422)->assertJsonValidationErrors(['method']);
        $this->pay(10, ['payment_date' => now()->addDay()->toDateString()])->assertStatus(422)->assertJsonValidationErrors(['payment_date']);
        $this->pay(10, ['method' => 'bank_transfer'])->assertStatus(422)->assertJsonValidationErrors(['reference_no']);
        // No advance payments / overpayment
        $this->pay(45.01)->assertStatus(422)->assertJsonValidationErrors(['amount']);

        $this->pay(45)->assertStatus(201);
        $this->pay(1)->assertStatus(422)->assertJsonValidationErrors(['amount']);
    }

    public function test_same_request_sent_twice_is_recorded_once(): void
    {
        $this->pay(10, ['idempotency_key' => 'same-key-123'])->assertStatus(201);
        $this->pay(10, ['idempotency_key' => 'same-key-123'])->assertStatus(200)->assertJsonPath('message', 'This payment was already recorded.');

        $this->assertSame(1, Payment::count());
        $this->assertEquals(35, Enrollment::find($this->enrollmentId)->balance);
    }

    public function test_transfer_reference_cannot_be_used_twice(): void
    {
        $this->pay(10, ['method' => 'mobile_banking', 'reference_no' => 'ABA-778899'])->assertStatus(201);
        $this->pay(10, ['method' => 'mobile_banking', 'reference_no' => 'ABA-778899'])->assertStatus(422)->assertJsonValidationErrors(['reference_no']);
    }

    public function test_void_reverses_payment_and_marks_invoice_void(): void
    {
        $paymentId = $this->pay(45)->json('payment.id');

        $this->postJson("/api/payments/{$paymentId}/void", ['reason' => ''])->assertStatus(422);
        $this->postJson("/api/payments/{$paymentId}/void", ['reason' => 'Wrong student selected'])
            ->assertOk()
            ->assertJsonPath('payment.status', 'voided')
            ->assertJsonPath('payment.invoice.status', 'void');

        $enrollment = Enrollment::find($this->enrollmentId);
        $this->assertEquals(45, $enrollment->balance);
        $this->assertSame('unpaid', $enrollment->payment_status);
        $this->postJson("/api/payments/{$paymentId}/void", ['reason' => 'Again please'])->assertStatus(422);

        // History is preserved
        $this->assertSame(1, Payment::count());
        $this->assertSame(1, Invoice::count());
    }

    public function test_refunds(): void
    {
        $this->pay(45);

        $refund = fn (float $amount, array $extra = []) => $this->postJson("/api/enrollments/{$this->enrollmentId}/refunds", array_merge([
            'amount' => $amount, 'method' => 'cash', 'payment_date' => now()->toDateString(), 'reason' => 'Student moved abroad',
        ], $extra));

        $refund(10, ['reason' => ''])->assertStatus(422)->assertJsonValidationErrors(['reason']);
        $refund(50)->assertStatus(422)->assertJsonValidationErrors(['amount']);
        $refund(45)->assertStatus(201);

        $enrollment = Enrollment::find($this->enrollmentId);
        $this->assertSame('refunded', $enrollment->payment_status);
        $this->assertEquals(0, $enrollment->amount_paid);
    }

    public function test_finalized_invoice_and_payment_cannot_be_modified_or_deleted(): void
    {
        $invoiceId = $this->pay(45)->json('payment.invoice.id');
        $invoice = Invoice::find($invoiceId);

        try {
            $invoice->update(['total' => 1]);
            $this->fail('Invoice was modified.');
        } catch (LogicException) {
        }
        try {
            $invoice->delete();
            $this->fail('Invoice was deleted.');
        } catch (LogicException) {
        }
        try {
            Payment::first()->update(['amount' => 1]);
            $this->fail('Payment was modified.');
        } catch (LogicException) {
        }

        // There is no API route to change an invoice
        $this->putJson("/api/invoices/{$invoiceId}", ['total' => 1])->assertStatus(405);
        $this->deleteJson("/api/invoices/{$invoiceId}")->assertStatus(405);
    }

    public function test_permissions(): void
    {
        // A branch Admin takes payments, but voiding and refunding are left to the Manager
        $paymentId = $this->pay(10)->assertStatus(201)->json('payment.id');
        Sanctum::actingAs(User::factory()->role('admin')->create());
        $this->getJson('/api/payments')->assertOk();
        $this->pay(5)->assertStatus(201);
        $this->postJson("/api/payments/{$paymentId}/void", ['reason' => 'Typing mistake'])->assertStatus(403);
        $this->postJson("/api/enrollments/{$this->enrollmentId}/refunds", [])->assertStatus(403);
        // Staff (view only) cannot see finance
        Sanctum::actingAs(User::factory()->create());
        $this->getJson('/api/payments')->assertStatus(403);
        $this->pay(1)->assertStatus(403);
        // A teacher cannot see finance at all
        Sanctum::actingAs(User::factory()->role('teacher', null, $this->makeTeacher()->id)->create());
        $this->getJson('/api/payments')->assertStatus(403);
        $this->getJson('/api/reports/payments')->assertStatus(403);
    }

    public function test_user_who_received_money_cannot_be_deleted(): void
    {
        $this->pay(10);
        Sanctum::actingAs(User::factory()->admin()->create());
        $this->deleteJson("/api/users/{$this->cashier->id}")->assertStatus(409);
    }

    public function test_payments_are_audited(): void
    {
        $paymentId = $this->pay(10)->json('payment.id');
        $this->postJson("/api/payments/{$paymentId}/void", ['reason' => 'Typing mistake']);

        $this->assertDatabaseHas('audit_logs', ['action' => 'created', 'auditable_type' => 'Payment', 'user_id' => $this->cashier->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'void', 'auditable_type' => 'Payment']);
    }
}
