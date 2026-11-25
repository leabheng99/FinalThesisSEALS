<?php

namespace App\Http\Requests\SchoolClass;

use App\Http\Requests\ApiRequest;
use App\Models\SchoolClass;
use Illuminate\Validation\Rule;

class GetClassesRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            ...$this->listRules(),
            'branch_id' => 'nullable|integer',
            'course_id' => 'nullable|integer',
            'course_level_id' => 'nullable|integer',
            'academic_term_id' => 'nullable|integer',
            'classroom_id' => 'nullable|integer',
            'teacher_id' => 'nullable|integer',
            'status' => ['nullable', Rule::in(SchoolClass::STATUSES)],
            'availability' => 'nullable|in:full,available',
        ];
    }
}
