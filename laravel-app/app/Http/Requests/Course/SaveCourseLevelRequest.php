<?php

namespace App\Http\Requests\Course;

use App\Http\Requests\ApiRequest;
use App\Models\CourseLevel;
use Illuminate\Validation\Rule;

class SaveCourseLevelRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'level_name' => ['required', 'string', 'max:100',
                Rule::unique('course_levels', 'level_name')->where('course_id', (int) $this->route('courseId'))->ignore($this->route('levelId'))],
            'sort_order' => 'nullable|integer|min:0|max:1000',
            'fee' => 'nullable|numeric|min:0|max:1000000|decimal:0,2',
            'duration_months' => 'nullable|integer|min:1|max:120',
            'description' => 'nullable|string|max:2000',
            'status' => ['required', Rule::in(CourseLevel::STATUSES)],
        ];
    }

    public function messages(): array
    {
        return ['level_name.unique' => 'This level already exists in the course.'];
    }
}
