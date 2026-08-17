<?php

declare(strict_types=1);

namespace Laraverse\LaravelAuth\Http\Requests;

class LoginRequest extends BaseFormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ];
    }
}
