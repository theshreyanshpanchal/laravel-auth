<?php

declare(strict_types=1);

namespace Laraverse\LaravelAuth\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Laraverse\LaravelAuth\Http\Requests\ChangePasswordRequest;
use Laraverse\LaravelAuth\Http\Requests\ForgotPasswordRequest;
use Laraverse\LaravelAuth\Http\Requests\ResetPasswordRequest;
use Laraverse\LaravelAuth\Http\Traits\ApiResponse;
use Laraverse\LaravelAuth\Services\PasswordService;

class PasswordController
{
    use ApiResponse;

    public function __construct(
        protected PasswordService $passwordService,
    ) {
    }

    public function forgot(ForgotPasswordRequest $request): JsonResponse
    {
        $this->passwordService->forgot($request->validated('email'));

        return $this->successResponse(
            200,
            'If the email exists, a password reset OTP has been sent.'
        );
    }

    public function reset(ResetPasswordRequest $request): JsonResponse
    {
        $result = $this->passwordService->reset($request->validated());

        if (isset($result['error'])) {
            return $this->errorResponse($result['status'], $result['message']);
        }

        return $this->successResponse(200, 'Password reset successfully');
    }

    public function change(ChangePasswordRequest $request): JsonResponse
    {
        $this->passwordService->change(
            $request->user(),
            $request->validated('password')
        );

        return $this->successResponse(200, 'Password changed successfully');
    }
}
