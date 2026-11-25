<?php

namespace App\Http\Requests\Classroom;

use App\Models\Classroom;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClassroomStatusRequest extends FormRequest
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
            'status' => ['required', Rule::in(Classroom::STATUSES)],
        ];
    }
}
