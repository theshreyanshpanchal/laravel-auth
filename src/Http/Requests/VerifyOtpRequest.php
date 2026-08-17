<?php

declare(strict_types=1);

namespace Laraverse\LaravelAuth\Http\Requests;

class VerifyOtpRequest extends BaseFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'otp' => ['required', 'string', 'size:6'],
        ];
    }
}
