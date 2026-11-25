<?php

namespace App\Http\Requests\AcademicTerm;

use App\Http\Requests\ApiRequest;
use App\Models\AcademicTerm;
use Illuminate\Validation\Rule;

class SaveAcademicTermRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'term_code' => ['required', 'string', 'max:30', Rule::unique('academic_terms', 'term_code')->ignore($this->route('id'))],
            'term_name' => 'required|string|max:100',
            'start_date' => 'required|date_format:Y-m-d',
            'end_date' => 'required|date_format:Y-m-d|after_or_equal:start_date',
            'status' => ['required', Rule::in(AcademicTerm::STATUSES)],
        ];
    }
}
