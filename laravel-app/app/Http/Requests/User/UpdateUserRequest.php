<?php

namespace App\Http\Requests\User;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateUserRequest extends FormRequest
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
            'name' => 'required|string|max:100',
            // Sign-in name: letters, numbers, dot, dash, underscore
            'username' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('users', 'username')->ignore($this->route('id'))],
            'password' => ['nullable', 'string', Password::min(8)->letters()->numbers(), 'max:72'],
            'role_id' => 'required|integer|exists:roles,id',
            'branch_id' => 'nullable|integer|exists:branches,id',
            'teacher_id' => 'nullable|integer|exists:teachers,id',
            'status' => ['required', Rule::in(User::STATUSES)],
        ];
    }

    public function messages(): array
    {
        return ['username.regex' => 'The username may only contain letters, numbers, dots, dashes and underscores (no spaces).'];
    }
}
