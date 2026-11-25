<?php

namespace App\Http\Requests\Report;

use App\Http\Requests\ApiRequest;
use App\Models\Enrollment;
use App\Models\Payment;
use Illuminate\Validation\Rule;

class ReportRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'keyword' => 'nullable|string|max:100',
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|in:10,25,50,100',
            // all=1 returns every row (max 5000) for Excel export / printing
            'all' => 'nullable|boolean',
            'date_from' => 'nullable|date_format:Y-m-d',
            'date_to' => 'nullable|date_format:Y-m-d|after_or_equal:date_from',
            'branch_id' => 'nullable|integer',
            'course_id' => 'nullable|integer',
            'classroom_id' => 'nullable|integer',
            'class_id' => 'nullable|integer',
            'academic_term_id' => 'nullable|integer',
            'status' => ['nullable', Rule::in(Enrollment::STATUSES)],
            'payment_status' => ['nullable', Rule::in(Enrollment::PAYMENT_STATUSES)],
            'type' => ['nullable', Rule::in(Payment::TYPES)],
            'method' => ['nullable', Rule::in(Payment::METHODS)],
            'group' => 'nullable|in:day,month,year',
            'sort' => 'nullable|string|max:50',
            'direction' => 'nullable|in:asc,desc',
        ];
    }
}
