<?php

namespace App\Http\Requests\Schedule;

use App\Models\Schedule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GetSchedulesRequest extends FormRequest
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
            'keyword' => 'nullable|string|max:50',
            'status' => ['nullable', Rule::in(Schedule::STATUSES)],
            'course_id' => 'nullable|integer|exists:courses,id',
            'teacher_id' => 'nullable|integer|exists:teachers,id',
            'classroom_id' => 'nullable|integer|exists:classrooms,id',
            'branch_id' => 'nullable|integer|exists:branches,id',
            'day' => 'nullable|integer|between:1,7',
            'per_page' => 'nullable|integer|in:10,25,50,100',
            'page' => 'nullable|integer|min:1',
        ];
    }
}
