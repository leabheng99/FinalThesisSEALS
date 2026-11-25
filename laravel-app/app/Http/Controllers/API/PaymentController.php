<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Http\Requests\Payment\CreatePaymentRequest;
use App\Http\Requests\Payment\CreateRefundRequest;
use App\Http\Requests\Payment\GetPaymentsRequest;
use App\Http\Requests\Payment\VoidPaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Enrollment;
use App\Models\Payment;
use App\Services\PaymentService;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    private const RELATIONS = [
        'invoice:id,payment_id,invoice_number,status',
        'receiver:id,name',
        'voider:id,name',
        'enrollment:id,student_id,class_id,total_fee,amount_paid,balance,payment_status,status',
        'enrollment.student:id,student_code,full_name,latin_name,phone,guardian_phone,branch_id',
        'enrollment.schoolClass:id,branch_id,course_id,class_code,class_name,capacity',
        'enrollment.schoolClass.branch:id,branch_code,branch_name',
        'enrollment.schoolClass.course:id,course_code,course_name',
    ];

    public function __construct(private PaymentService $service)
    {
    }

    public function getPayments(GetPaymentsRequest $request)
    {
        $branch = $this->branchFilter($request);

        $payments = Payment::query()
            ->with(self::RELATIONS)
            ->when($branch, fn ($q) => $q->whereHas('enrollment.schoolClass', fn ($c) => $c->where('branch_id', $branch)))
            ->when($request->input('course_id'), fn ($q, $v) => $q->whereHas('enrollment.schoolClass', fn ($c) => $c->where('course_id', $v)))
            ->when($request->input('student_id'), fn ($q, $v) => $q->whereHas('enrollment', fn ($e) => $e->where('student_id', $v)))
            ->when($request->input('type'), fn ($q, $v) => $q->where('type', $v))
            ->when($request->input('method'), fn ($q, $v) => $q->where('method', $v))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->input('date_from'), fn ($q, $v) => $q->where('payment_date', '>=', $v))
            ->when($request->input('date_to'), fn ($q, $v) => $q->where('payment_date', '<=', $v))
            ->when($request->input('keyword'), function ($q, $k) {
                $q->where(fn ($w) => $w->where('reference_no', 'like', "%{$k}%")
                    ->orWhereHas('invoice', fn ($i) => $i->where('invoice_number', 'like', "%{$k}%"))
                    ->orWhereHas('enrollment.student', fn ($s) => $s->search($k)));
            })
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->paginate($request->input('per_page', 25), ['*'], 'page', $request->input('page', 1));

        return response([
            'payments' => PaymentResource::collection($payments),
            'meta' => $this->paginationMeta($payments),
        ], 200);
    }

    /**
     * Receive a payment on an enrollment. Issues the invoice automatically.
     * Re-sending the same idempotency_key returns the original payment (200) instead of paying twice.
     */
    public function createPayment(CreatePaymentRequest $request, int $enrollmentId)
    {
        $enrollment = Enrollment::findOrFail($enrollmentId);
        [$payment, $created] = $this->service->pay($enrollment, $request->validated(), $request->user());

        return response([
            'message' => $created ? 'Payment received. Invoice issued.' : 'This payment was already recorded.',
            'payment' => new PaymentResource($payment->load(self::RELATIONS)),
        ], $created ? 201 : 200);
    }

    public function createRefund(CreateRefundRequest $request, int $enrollmentId)
    {
        $enrollment = Enrollment::findOrFail($enrollmentId);
        $refund = $this->service->refund($enrollment, $request->validated(), $request->user());

        return response([
            'message' => 'Refund recorded.',
            'payment' => new PaymentResource($refund->load(self::RELATIONS)),
        ], 201);
    }

    public function voidPayment(VoidPaymentRequest $request, int $id)
    {
        $payment = $this->service->void(Payment::findOrFail($id), $request->input('reason'), $request->user());

        return response([
            'message' => $payment->type === 'refund' ? 'Refund voided.' : 'Payment voided. Its invoice is now marked VOID.',
            'payment' => new PaymentResource($payment->load(self::RELATIONS)),
        ], 200);
    }

    public function readPayment(Request $request, int $id)
    {
        $payment = Payment::with(self::RELATIONS)->visibleTo($request->user())->findOrFail($id);

        return response(['payment' => new PaymentResource($payment)], 200);
    }
}
