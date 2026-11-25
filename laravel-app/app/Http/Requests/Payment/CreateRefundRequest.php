<?php

namespace App\Http\Requests\Payment;

use App\Http\Requests\ApiRequest;
use App\Models\Payment;
use Illuminate\Validation\Rule;

class CreateRefundRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'amount' => 'required|numeric|gt:0|max:1000000|decimal:0,2',
            'method' => ['required', Rule::in(Payment::METHODS)],
            'payment_date' => 'required|date_format:Y-m-d|before_or_equal:today',
            'reference_no' => 'nullable|string|max:100',
            'reason' => 'required|string|min:5|max:255',
            'note' => 'nullable|string|max:1000',
            'idempotency_key' => 'nullable|string|min:8|max:64|unique:payments,idempotency_key',
        ];
    }

    public function messages(): array
    {
        return ['idempotency_key.unique' => 'This refund has already been recorded.'];
    }
}
