<?php

declare(strict_types=1);

namespace Laraverse\LaravelAuth\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Laraverse\LaravelAuth\Http\Requests\AdminLoginRequest;
use Laraverse\LaravelAuth\Services\SessionAuthService;

class AuthController
{
    public function __construct(
        protected SessionAuthService $sessionAuthService,
    ) {
    }

    public function showLogin(): View
    {
        return view('laravel-auth::admin.auth.login');
    }

    public function login(AdminLoginRequest $request): RedirectResponse
    {
        if (! $this->sessionAuthService->login($request->validated())) {
            return back()
                ->withInput($request->only('email', 'remember'))
                ->withErrors(['email' => 'Invalid credentials or you do not have admin access.']);
        }

        $request->session()->regenerate();

        if ($request->user()?->must_change_password) {
            return redirect()
                ->route('admin.password.edit')
                ->with('status', 'Please change your default password before continuing.');
        }

        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        $this->sessionAuthService->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
