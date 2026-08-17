<?php

use Illuminate\Support\Facades\Route;
use Laraverse\LaravelAuth\Http\Controllers\Admin\AuthController;
use Laraverse\LaravelAuth\Http\Controllers\Admin\DashboardController;
use Laraverse\LaravelAuth\Http\Controllers\Admin\PasswordController;
use Laraverse\LaravelAuth\Http\Controllers\Admin\UserController;

Route::middleware('guest:web')->group(function (): void {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])
        ->middleware('throttle:laravel-auth-admin-login')
        ->name('login.submit');
});

Route::middleware([
    'auth:web',
    'role:'.config('laravel-auth.admin.role', 'admin'),
    'admin.force-password-change',
])->group(function (): void {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('users', [UserController::class, 'index'])
        ->middleware('permission:view-users')
        ->name('users.index');

    Route::get('password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('password', [PasswordController::class, 'update'])->name('password.update');
});
