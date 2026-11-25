<?php

namespace App\Http\Requests\Payment;

use App\Http\Requests\ApiRequest;
use App\Models\Payment;
use Illuminate\Validation\Rule;

class GetPaymentsRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            ...$this->listRules(),
            'branch_id' => 'nullable|integer',
            'course_id' => 'nullable|integer',
            'student_id' => 'nullable|integer',
            'type' => ['nullable', Rule::in(Payment::TYPES)],
            'method' => ['nullable', Rule::in(Payment::METHODS)],
            'status' => ['nullable', Rule::in(Payment::STATUSES)],
            'date_from' => 'nullable|date_format:Y-m-d',
            'date_to' => 'nullable|date_format:Y-m-d|after_or_equal:date_from',
        ];
    }
}
