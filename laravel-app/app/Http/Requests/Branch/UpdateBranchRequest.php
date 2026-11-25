<?php

namespace App\Http\Requests\Branch;

use App\Models\Branch;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBranchRequest extends FormRequest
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
            'branch_code' => ['required', 'string', 'max:50', Rule::unique('branches', 'branch_code')->ignore($this->route('id'))],
            'branch_name' => 'required|string|max:150',
            'manager_name' => 'nullable|string|max:150',
            'phone' => 'required|string|max:30|regex:/^[0-9+\-\s()]+$/',
            'email' => 'nullable|email|max:150',
            'address' => 'required|string|max:1000',
            'city' => 'nullable|string|max:100',
            'description' => 'nullable|string|max:2000',
            'status' => ['required', Rule::in(Branch::STATUSES)],
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex' => 'The phone number may only contain digits, spaces, +, -, ( and ).',
        ];
    }
}
