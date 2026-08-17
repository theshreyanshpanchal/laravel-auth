<?php

declare(strict_types=1);

namespace Laraverse\LaravelAuth\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laraverse\LaravelAuth\Http\Requests\UpdateProfileRequest;
use Laraverse\LaravelAuth\Http\Resources\UserResource;
use Laraverse\LaravelAuth\Http\Traits\ApiResponse;
use Laraverse\LaravelAuth\Services\ProfileService;

class ProfileController
{
    use ApiResponse;

    public function __construct(
        protected ProfileService $profileService,
    ) {
    }

    public function show(Request $request): JsonResponse
    {
        return $this->successResponse(200, 'Profile fetched successfully', [
            'user' => new UserResource($request->user()),
        ]);
    }

    public function update(UpdateProfileRequest $request): JsonResponse
    {
        $user = $this->profileService->update(
            $request->user(),
            $request->validated()
        );

        return $this->successResponse(200, 'Profile updated successfully', [
            'user' => new UserResource($user),
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $this->profileService->delete($request->user());

        return $this->successResponse(200, 'Account deleted successfully');
    }
}
