<?php

namespace App\Http\Requests\Classroom;

use App\Models\Classroom;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClassroomRequest extends FormRequest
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
            'branch_id' => 'required|integer|exists:branches,id',
            'classroom_code' => ['required', 'string', 'max:50', Rule::unique('classrooms', 'classroom_code')->where('branch_id', (int) $this->input('branch_id'))->ignore($this->route('id'))],
            'classroom_name' => 'required|string|max:150',
            'building' => 'nullable|string|max:100',
            'floor' => 'nullable|string|max:50',
            'capacity' => 'required|integer|min:1|max:10000',
            'description' => 'nullable|string|max:2000',
            'status' => ['required', Rule::in(Classroom::STATUSES)],
        ];
    }

    public function messages(): array
    {
        return [
            'classroom_code.unique' => 'This classroom code already exists in the selected branch.',
            'capacity.min' => 'The capacity must be greater than zero.',
        ];
    }
}
