<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Base request: access is decided by the route middleware (auth + permission) and by
 * branch-scope checks in the controllers/services, so authorize() always passes here.
 */
abstract class ApiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Standard list parameters. */
    protected function listRules(): array
    {
        return [
            'keyword' => 'nullable|string|max:100',
            'per_page' => 'nullable|integer|in:10,25,50,100',
            'page' => 'nullable|integer|min:1',
        ];
    }
}
