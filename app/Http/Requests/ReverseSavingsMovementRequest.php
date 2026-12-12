<?php

namespace App\Http\Requests;

class ReverseSavingsMovementRequest extends SaveSavingsMovementRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        return ['operation_key' => ['required', 'uuid'], 'reason' => ['required', 'string', 'max:1000']];
    }
}
