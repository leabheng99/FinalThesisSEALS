<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'enrollment_id' => $this->enrollment_id,
            'type' => $this->type,
            'payment_date' => $this->payment_date?->toDateString(),
            'amount' => (float) $this->amount,
            'method' => $this->method,
            'reference_no' => $this->reference_no,
            'balance_before' => (float) $this->balance_before,
            'balance_after' => (float) $this->balance_after,
            'status' => $this->status,
            'reason' => $this->reason,
            'note' => $this->note,
            'voided_at' => $this->voided_at,
            'void_reason' => $this->void_reason,
            'invoice' => $this->whenLoaded('invoice', fn () => $this->invoice?->only(['id', 'invoice_number', 'status'])),
            'received_by' => $this->whenLoaded('receiver', fn () => $this->receiver?->only(['id', 'name'])),
            'voided_by' => $this->whenLoaded('voider', fn () => $this->voider?->only(['id', 'name'])),
            'enrollment' => $this->whenLoaded('enrollment', fn () => new EnrollmentResource($this->enrollment)),
            'created_at' => $this->created_at,
        ];
    }
}
