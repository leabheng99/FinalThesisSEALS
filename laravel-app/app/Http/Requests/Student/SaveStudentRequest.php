<?php

namespace App\Http\Requests\Student;

use App\Http\Requests\ApiRequest;
use App\Models\Enrollment;
use App\Models\Student;
use App\Rules\PhoneNumber;
use Illuminate\Validation\Rule;

class SaveStudentRequest extends ApiRequest
{
    /** Branch-limited users may only write records of their own branch. */
    public function authorize(): bool
    {
        return !$this->filled('branch_id') || $this->user()->canAccessBranch((int) $this->input('branch_id'));
    }

    public function rules(): array
    {
        $creating = $this->isMethod('post');

        return [
            'branch_id' => 'required|integer|exists:branches,id',
            'full_name' => 'required|string|min:2|max:150',
            'latin_name' => 'nullable|string|max:150',
            'gender' => ['required', Rule::in(Student::GENDERS)],
            'date_of_birth' => 'nullable|date_format:Y-m-d|after:1900-01-01|before:today',
            'phone' => ['nullable', 'string', 'max:20', 'required_without:guardian_phone', new PhoneNumber()],
            'address' => 'nullable|string|max:1000',
            'guardian_name' => 'nullable|string|max:150|required_with:guardian_phone',
            'guardian_relationship' => 'nullable|string|max:50',
            'guardian_phone' => ['nullable', 'string', 'max:20', new PhoneNumber()],
            'registration_date' => 'required|date_format:Y-m-d|before_or_equal:today',
            'status' => [$creating ? 'nullable' : 'required', Rule::in(Student::STATUSES)],
            'note' => 'nullable|string|max:2000',
            'confirm_duplicate' => 'nullable|boolean',

            // Optional first enrollment, saved in the same transaction as the registration
            'enrollment' => $creating ? 'nullable|array' : 'prohibited',
            'enrollment.class_id' => 'required_with:enrollment|integer|exists:classes,id',
            'enrollment.course_id' => 'nullable|integer',
            'enrollment.quantity' => 'nullable|integer|min:1|max:60',
            'enrollment.discount_type' => ['nullable', Rule::in(Enrollment::DISCOUNT_TYPES)],
            'enrollment.discount_value' => 'nullable|numeric|min:0|max:1000000|decimal:0,2',
            'enrollment.override_capacity' => 'nullable|boolean',
            'enrollment.override_reason' => 'nullable|string|max:255',
            'enrollment.allow_cross_branch' => 'nullable|boolean',
            'enrollment.note' => 'nullable|string|max:1000',
        ];
    }

    public function messages(): array
    {
        return [
            'phone.required_without' => 'Enter the student phone or the guardian phone.',
            'guardian_name.required_with' => 'Enter the guardian name for the guardian phone.',
            'date_of_birth.before' => 'The date of birth must be in the past.',
            'registration_date.before_or_equal' => 'The registration date cannot be in the future.',
            'enrollment.class_id.required_with' => 'Select a class, or turn off "Enroll now".',
        ];
    }

    /** Validated data with phone numbers normalised to digits (and a leading +). */
    public function studentData(): array
    {
        $data = collect($this->validated())->except(['confirm_duplicate', 'enrollment'])->all();
        foreach (['phone', 'guardian_phone'] as $key) {
            if (array_key_exists($key, $data)) {
                $data[$key] = Student::normalisePhone($data[$key]);
            }
        }
        return $data;
    }
}
