<?php

declare(strict_types=1);

namespace Laraverse\LaravelAuth\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Laraverse\LaravelAuth\Http\Requests\ResendOtpRequest;
use Laraverse\LaravelAuth\Http\Requests\VerifyOtpRequest;
use Laraverse\LaravelAuth\Http\Resources\UserResource;
use Laraverse\LaravelAuth\Http\Traits\ApiResponse;
use Laraverse\LaravelAuth\Services\AuthService;

class EmailVerificationController
{
    use ApiResponse;

    public function __construct(
        protected AuthService $authService,
    ) {
    }

    public function verify(VerifyOtpRequest $request): JsonResponse
    {
        $result = $this->authService->verifyEmail(
            $request->validated('email'),
            $request->validated('otp')
        );

        if (isset($result['error'])) {
            return $this->errorResponse($result['status'], $result['message']);
        }

        return $this->successResponse(200, 'Email verified successfully', [
            'user' => new UserResource($result['user']),
        ]);
    }

    public function resend(ResendOtpRequest $request): JsonResponse
    {
        $this->authService->resendVerification($request->validated('email'));

        return $this->successResponse(
            200,
            'If the email exists and is unverified, a new OTP has been sent.'
        );
    }
}
