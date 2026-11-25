<?php

namespace App\Http\Requests\Teacher;

use App\Models\Teacher;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTeacherRequest extends FormRequest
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
            'teacher_code' => ['required', 'string', 'max:30', Rule::unique('teachers', 'teacher_code')->ignore($this->route('id'))],
            'full_name' => 'required|string|max:150',
            'gender' => ['required', Rule::in(Teacher::GENDERS)],
            'phone' => 'required|string|max:30|regex:/^[0-9+\-\s()]+$/',
            'email' => 'nullable|email|max:150',
            'address' => 'nullable|string|max:1000',
            'note' => 'nullable|string|max:2000',
            'status' => ['required', Rule::in(Teacher::STATUSES)],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'The phone number may only contain digits, spaces, +, -, ( and ).',
        ];
    }
}
