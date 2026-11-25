<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EnrollmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'student_id' => $this->student_id,
            'class_id' => $this->class_id,
            'enrollment_date' => $this->enrollment_date?->toDateString(),
            'start_date' => $this->start_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'quantity' => $this->quantity,
            'unit_price' => (float) $this->unit_price,
            'subtotal' => (float) $this->subtotal,
            'discount_type' => $this->discount_type,
            'discount_value' => (float) $this->discount_value,
            'discount_amount' => (float) $this->discount_amount,
            'total_fee' => (float) $this->total_fee,
            'amount_paid' => (float) $this->amount_paid,
            'balance' => (float) $this->balance,
            'payment_status' => $this->payment_status,
            'status' => $this->status,
            'capacity_override' => $this->capacity_override,
            'cross_branch' => $this->cross_branch,
            'override_reason' => $this->override_reason,
            'note' => $this->note,
            'student' => $this->whenLoaded('student', fn () => $this->student?->only(['id', 'student_code', 'full_name', 'latin_name', 'gender', 'phone', 'guardian_phone', 'branch_id', 'status'])),
            'class' => $this->whenLoaded('schoolClass', fn () => $this->schoolClass ? new ClassResource($this->schoolClass) : null),
            'payments' => PaymentResource::collection($this->whenLoaded('payments')),
            'enrolled_by' => $this->whenLoaded('enrolledBy', fn () => $this->enrolledBy?->only(['id', 'name'])),
            'created_at' => $this->created_at,
        ];
    }
}
