<?php

declare(strict_types=1);

namespace Laraverse\LaravelAuth\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Laraverse\LaravelAuth\Http\Traits\ApiResponse;

class BaseFormRequest extends FormRequest
{
    use ApiResponse;

    public function authorize(): bool
    {
        return true;
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            $this->errorResponse(422, 'Given data is invalid', $validator->errors())
        );
    }
}
