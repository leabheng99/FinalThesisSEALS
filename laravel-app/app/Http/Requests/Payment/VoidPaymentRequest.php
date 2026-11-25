<?php

namespace App\Http\Requests\Payment;

use App\Http\Requests\ApiRequest;

class VoidPaymentRequest extends ApiRequest
{
    public function rules(): array
    {
        return ['reason' => 'required|string|min:5|max:255'];
    }
}
