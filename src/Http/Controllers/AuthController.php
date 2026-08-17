<?php

declare(strict_types=1);

namespace Laraverse\LaravelAuth\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laraverse\LaravelAuth\Http\Requests\LoginRequest;
use Laraverse\LaravelAuth\Http\Requests\RegisterRequest;
use Laraverse\LaravelAuth\Http\Resources\UserResource;
use Laraverse\LaravelAuth\Http\Traits\ApiResponse;
use Laraverse\LaravelAuth\Services\AuthService;

class AuthController
{
    use ApiResponse;

    public function __construct(
        protected AuthService $authService,
    ) {
    }

    public function register(RegisterRequest $request): JsonResponse
    {
        $user = $this->authService->register($request->validated());

        return $this->successResponse(
            201,
            'Registered successfully. Please verify the OTP sent to your email.',
            [
                'user' => new UserResource($user),
            ]
        );
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $result = $this->authService->login($request->validated());

        if (isset($result['error'])) {
            return $this->errorResponse($result['status'], $result['message']);
        }

        return $this->successResponse(200, 'Logged in successfully', [
            'token' => $result['token'],
            'token_type' => 'Bearer',
            'user' => new UserResource($result['user']),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout($request->user());

        return $this->successResponse(200, 'Logged out successfully');
    }
}
