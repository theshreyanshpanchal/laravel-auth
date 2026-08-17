<?php

use Illuminate\Support\Facades\Route;
use Laraverse\LaravelAuth\Http\Controllers\AuthController;
use Laraverse\LaravelAuth\Http\Controllers\EmailVerificationController;
use Laraverse\LaravelAuth\Http\Controllers\PasswordController;
use Laraverse\LaravelAuth\Http\Controllers\ProfileController;

Route::middleware('throttle:laravel-auth-guest')->group(function (): void {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
    Route::post('email/verify', [EmailVerificationController::class, 'verify']);
    Route::post('email/resend', [EmailVerificationController::class, 'resend']);
    Route::post('forgot-password', [PasswordController::class, 'forgot']);
    Route::post('reset-password', [PasswordController::class, 'reset']);
});

Route::middleware('auth:sanctum')->group(function (): void {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::put('password', [PasswordController::class, 'change']);

    Route::get('profile', [ProfileController::class, 'show'])
        ->middleware('permission:'.config('laravel-auth.permission_middleware.profile.show', 'view-profile'));

    Route::put('profile', [ProfileController::class, 'update'])
        ->middleware('permission:'.config('laravel-auth.permission_middleware.profile.update', 'update-profile'));

    Route::delete('account', [ProfileController::class, 'destroy']);
});
