<?php

namespace App\Http\Requests\Classroom;

use App\Models\Classroom;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GetClassroomsRequest extends FormRequest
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
            'branch_id' => 'nullable|integer|exists:branches,id',
            'status' => ['nullable', Rule::in(Classroom::STATUSES)],
            'per_page' => 'nullable|integer|in:10,25,50,100',
            'page' => 'nullable|integer|min:1',
        ];
    }
}
