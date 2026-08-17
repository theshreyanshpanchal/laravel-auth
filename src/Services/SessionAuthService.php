<?php

declare(strict_types=1);

namespace Laraverse\LaravelAuth\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Laraverse\LaravelAuth\Models\User;

class SessionAuthService
{
    /**
     * @param  array{email: string, password: string, remember?: bool}  $credentials
     */
    public function login(array $credentials): bool
    {
        $remember = (bool) ($credentials['remember'] ?? false);

        if (! Auth::guard($this->guard())->attempt([
            'email' => $credentials['email'],
            'password' => $credentials['password'],
        ], $remember)) {
            return false;
        }

        /** @var Model&Authenticatable $user */
        $user = Auth::guard($this->guard())->user();

        if (! $user->hasRole($this->adminRole())) {
            Auth::guard($this->guard())->logout();

            return false;
        }

        $user->forceFill(['last_login_at' => now()])->save();

        return true;
    }

    public function logout(): void
    {
        Auth::guard($this->guard())->logout();
    }

    public function changePassword(Authenticatable $user, string $currentPassword, string $newPassword): bool
    {
        if (! Hash::check($currentPassword, $user->getAuthPassword())) {
            return false;
        }

        Auth::guard($this->guard())->logoutOtherDevices($currentPassword);

        $user->forceFill([
            'password' => $newPassword,
            'must_change_password' => false,
        ])->save();

        return true;
    }

    protected function adminRole(): string
    {
        return (string) config('laravel-auth.admin.role', 'admin');
    }

    protected function guard(): string
    {
        return (string) config('laravel-auth.session.guard', 'web');
    }

    /**
     * @return class-string<Model&Authenticatable>
     */
    protected function userModel(): string
    {
        return (string) config('laravel-auth.user_model', User::class);
    }
}
