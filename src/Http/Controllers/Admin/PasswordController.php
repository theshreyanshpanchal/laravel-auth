<?php

declare(strict_types=1);

namespace Laraverse\LaravelAuth\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Laraverse\LaravelAuth\Http\Requests\AdminChangePasswordRequest;
use Laraverse\LaravelAuth\Services\SessionAuthService;

class PasswordController
{
    public function __construct(
        protected SessionAuthService $sessionAuthService,
    ) {
    }

    public function edit(): View
    {
        return view('laravel-auth::admin.password.edit');
    }

    public function update(AdminChangePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();

        if (! $this->sessionAuthService->changePassword(
            $user,
            $request->validated('current_password'),
            $request->validated('password')
        )) {
            return back()->withErrors(['current_password' => 'The current password is incorrect.']);
        }

        $request->session()->regenerate();

        return redirect()
            ->route('admin.dashboard')
            ->with('status', 'Password updated successfully.');
    }
}
