<?php

namespace App\Http\Requests\Enrollment;

use App\Http\Requests\ApiRequest;
use App\Models\Enrollment;
use Illuminate\Validation\Rule;

class CreateEnrollmentRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'student_id' => 'required|integer|exists:students,id',
            'class_id' => 'required|integer|exists:classes,id',
            'branch_id' => 'nullable|integer',
            'course_id' => 'nullable|integer',
            'enrollment_date' => 'required|date_format:Y-m-d',
            'quantity' => 'nullable|integer|min:1|max:60',
            'discount_type' => ['nullable', Rule::in(Enrollment::DISCOUNT_TYPES)],
            'discount_value' => 'nullable|numeric|min:0|max:1000000|decimal:0,2',
            'override_capacity' => 'nullable|boolean',
            'override_reason' => 'nullable|string|max:255',
            'allow_cross_branch' => 'nullable|boolean',
            'note' => 'nullable|string|max:1000',
        ];
    }
}
