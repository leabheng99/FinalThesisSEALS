<?php

namespace App\Http\Requests\Enrollment;

use App\Http\Requests\ApiRequest;
use App\Models\Enrollment;
use Illuminate\Validation\Rule;

class UpdateEnrollmentStatusRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(Enrollment::STATUSES)],
            'override_capacity' => 'nullable|boolean',
            'override_reason' => 'nullable|string|max:255',
        ];
    }
}
