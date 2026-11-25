<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Phone number: an optional leading "+" then 8–15 digits once spaces, dashes and brackets are removed.
 * Accepts Cambodian numbers such as "012 345 678", "097-123-4567" and "+855 12 345 678".
 */
class PhoneNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!is_string($value) || !preg_match('/^[0-9+\-\s().]+$/', $value)) {
            $fail('The :attribute may only contain digits, spaces, +, -, ( and ).');
            return;
        }
        $normalised = (str_starts_with(trim($value), '+') ? '+' : '') . preg_replace('/\D/', '', $value);
        if (!preg_match('/^\+?\d{8,15}$/', $normalised)) {
            $fail('The :attribute must be a valid phone number (8 to 15 digits), e.g. 012 345 678.');
        }
    }
}
