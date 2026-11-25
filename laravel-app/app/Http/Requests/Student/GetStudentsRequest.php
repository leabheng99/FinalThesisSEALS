<?php

namespace App\Http\Requests\Student;

use App\Http\Requests\ApiRequest;
use App\Models\Student;
use Illuminate\Validation\Rule;

class GetStudentsRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            ...$this->listRules(),
            'branch_id' => 'nullable|integer',
            'course_id' => 'nullable|integer',
            'class_id' => 'nullable|integer',
            'gender' => ['nullable', Rule::in(Student::GENDERS)],
            'status' => ['nullable', Rule::in(Student::STATUSES)],
        ];
    }
}
