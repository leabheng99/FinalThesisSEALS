<?php

namespace App\Http\Requests\Schedule;

use App\Models\Schedule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CreateScheduleRequest extends FormRequest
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
            'course_id' => 'required|integer|exists:courses,id',
            'teacher_id' => 'required|integer|exists:teachers,id',
            'classroom_id' => 'required|integer|exists:classrooms,id',
            'days' => 'required|array|min:1|max:7',
            'days.*' => 'required|integer|distinct|between:1,7',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'note' => 'nullable|string|max:1000',
            'status' => ['required', Rule::in(Schedule::STATUSES)],
        ];
    }

    public function messages(): array
    {
        return [
            'days.required' => 'Please select at least one teaching day.',
            'days.min' => 'Please select at least one teaching day.',
            'end_time.after' => 'The end time must be later than the start time.',
        ];
    }
}
