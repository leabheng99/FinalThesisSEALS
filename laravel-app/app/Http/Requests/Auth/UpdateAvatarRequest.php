<?php

namespace App\Http\Requests\Auth;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAvatarRequest extends FormRequest
{
    /**
     * Every signed-in user may change their own photo (route middleware enforces authentication).
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // ~200 KB as base64; the frontend sends a 256x256 image of about 15-40 KB
            'avatar' => ['required', 'string', 'max:280000', 'regex:/^data:image\/(png|jpeg|webp);base64,[A-Za-z0-9+\/=]+$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'avatar.regex' => 'The photo must be a PNG, JPEG or WEBP image.',
            'avatar.max' => 'The photo must be smaller than 200 KB.',
        ];
    }
}
