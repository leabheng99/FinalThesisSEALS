<?php

namespace App\Http\Requests\Setting;

use App\Http\Requests\ApiRequest;

class UpdateSettingsRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'school_name' => 'required|string|max:150',
            'school_name_kh' => 'nullable|string|max:150',
            'school_phone' => 'nullable|string|max:50',
            'school_email' => 'nullable|email|max:150',
            'school_address' => 'nullable|string|max:500',
            // PNG / JPEG / WEBP as a data URL, at most ~300 KB
            'school_logo' => ['nullable', 'string', 'max:420000', 'regex:/^data:image\/(png|jpeg|webp);base64,[A-Za-z0-9+\/=]+$/'],
            'exchange_rate' => 'required|numeric|min:1|max:100000',
            'invoice_note' => 'nullable|string|max:500',
            'invoice_note_en' => 'nullable|string|max:500',
        ];
    }

    public function messages(): array
    {
        return [
            'school_logo.regex' => 'The logo must be a PNG, JPEG or WEBP image.',
            'school_logo.max' => 'The logo must be smaller than 300 KB.',
        ];
    }
}
