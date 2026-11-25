<?php

namespace App\Http\Requests\Course;

use App\Models\Course;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCourseRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     * (Route middleware already enforces authentication and admin access.)
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'course_code' => ['required', 'string', 'max:30', Rule::unique('courses', 'course_code')->ignore($this->route('id'))],
            'course_name' => 'required|string|max:150',
            'category' => ['nullable', Rule::in(Course::CATEGORIES)],
            'duration_months' => 'nullable|integer|min:1|max:120',
            'fee' => 'nullable|numeric|min:0|max:1000000|decimal:0,2',
            'description' => 'nullable|string|max:2000',
            'status' => ['required', Rule::in(Course::STATUSES)],
        ];
    }
}
