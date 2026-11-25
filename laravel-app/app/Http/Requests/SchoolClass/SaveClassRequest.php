<?php

namespace App\Http\Requests\SchoolClass;

use App\Http\Requests\ApiRequest;
use App\Models\SchoolClass;
use Illuminate\Validation\Rule;

class SaveClassRequest extends ApiRequest
{
    /** Branch-limited users may only write records of their own branch. */
    public function authorize(): bool
    {
        return !$this->filled('branch_id') || $this->user()->canAccessBranch((int) $this->input('branch_id'));
    }

    public function rules(): array
    {
        return [
            'branch_id' => 'required|integer|exists:branches,id',
            'course_id' => 'required|integer|exists:courses,id',
            'course_level_id' => 'nullable|integer|exists:course_levels,id',
            'academic_term_id' => 'required|integer|exists:academic_terms,id',
            'classroom_id' => 'nullable|integer|exists:classrooms,id',
            'teacher_id' => 'nullable|integer|exists:teachers,id',
            'class_code' => ['required', 'string', 'max:50',
                Rule::unique('classes', 'class_code')->where('branch_id', (int) $this->input('branch_id'))->ignore($this->route('id'))],
            'class_name' => 'required|string|max:150',
            'capacity' => 'required|integer|min:1|max:1000',
            'fee' => 'required|numeric|min:0|max:1000000|decimal:0,2',
            'fee_unit' => ['required', Rule::in(SchoolClass::FEE_UNITS)],
            'start_date' => 'required|date_format:Y-m-d',
            'end_date' => 'required|date_format:Y-m-d|after_or_equal:start_date',
            'days' => 'nullable|array|max:7|required_with:start_time',
            'days.*' => 'integer|between:1,7|distinct',
            'start_time' => 'nullable|date_format:H:i|required_with:end_time',
            'end_time' => 'nullable|date_format:H:i|required_with:start_time|after:start_time',
            'note' => 'nullable|string|max:2000',
            'status' => ['required', Rule::in(SchoolClass::STATUSES)],
        ];
    }

    public function messages(): array
    {
        return [
            'class_code.unique' => 'This class code already exists in the selected branch.',
            'capacity.min' => 'The capacity must be greater than zero.',
            'end_time.after' => 'The end time must be after the start time.',
            'days.required_with' => 'Select the study days for the study time.',
        ];
    }

    protected function prepareForValidation(): void
    {
        foreach (['start_time', 'end_time'] as $key) {
            if (is_string($this->input($key)) && strlen($this->input($key)) === 8) {
                $this->merge([$key => substr($this->input($key), 0, 5)]);
            }
        }
    }
}
