<?php

namespace App\Http\Requests\Role;

use App\Http\Requests\ApiRequest;

class UpdateRolePermissionsRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'permissions' => 'present|array',
            'permissions.*' => 'string|distinct|exists:permissions,slug',
        ];
    }
}
