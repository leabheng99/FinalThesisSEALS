<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InvoiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'invoice_number' => $this->invoice_number,
            'payment_id' => $this->payment_id,
            'branch_id' => $this->branch_id,
            'issue_date' => $this->issue_date?->toDateString(),
            'subtotal' => (float) $this->subtotal,
            'discount_amount' => (float) $this->discount_amount,
            'total' => (float) $this->total,
            'previous_balance' => (float) $this->previous_balance,
            'amount_paid' => (float) $this->amount_paid,
            'balance_due' => (float) $this->balance_due,
            'currency' => $this->currency,
            'exchange_rate' => (float) $this->exchange_rate,
            'snapshot' => $this->snapshot,
            'status' => $this->status,
            'voided_at' => $this->voided_at,
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($i) => [
                'id' => $i->id,
                'description' => $i->description,
                'quantity' => $i->quantity,
                'unit_label' => $i->unit_label,
                'unit_price' => (float) $i->unit_price,
                'amount' => (float) $i->amount,
            ])),
            'payment' => $this->whenLoaded('payment', fn () => new PaymentResource($this->payment)),
            'issued_by' => $this->whenLoaded('issuer', fn () => $this->issuer?->only(['id', 'name'])),
            'created_at' => $this->created_at,
        ];
    }
}
