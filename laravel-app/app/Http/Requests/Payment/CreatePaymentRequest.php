<?php

namespace App\Http\Requests\Payment;

use App\Http\Requests\ApiRequest;
use App\Models\Payment;
use Illuminate\Validation\Rule;

class CreatePaymentRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'amount' => 'required|numeric|gt:0|max:1000000|decimal:0,2',
            'method' => ['required', Rule::in(Payment::METHODS)],
            'payment_date' => 'required|date_format:Y-m-d|before_or_equal:today',
            // A bank or mobile transfer must carry its transaction reference
            'reference_no' => 'nullable|string|max:100|required_if:method,bank_transfer,mobile_banking',
            'note' => 'nullable|string|max:1000',
            'idempotency_key' => 'required|string|min:8|max:64',
        ];
    }

    public function messages(): array
    {
        return [
            'amount.gt' => 'The payment amount must be greater than zero.',
            'payment_date.before_or_equal' => 'The payment date cannot be in the future.',
            'reference_no.required_if' => 'Enter the transaction reference for bank / mobile banking payments.',
        ];
    }
}
