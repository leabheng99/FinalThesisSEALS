<?php

namespace App\Http\Requests\Enrollment;

use App\Http\Requests\ApiRequest;
use App\Models\Enrollment;
use Illuminate\Validation\Rule;

class UpdateEnrollmentRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'quantity' => 'sometimes|integer|min:1|max:60',
            'discount_type' => ['sometimes', Rule::in(Enrollment::DISCOUNT_TYPES)],
            'discount_value' => 'sometimes|nullable|numeric|min:0|max:1000000|decimal:0,2',
            'note' => 'sometimes|nullable|string|max:1000',
        ];
    }
}
