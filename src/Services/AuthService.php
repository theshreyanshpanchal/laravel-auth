<?php

declare(strict_types=1);

namespace Laraverse\LaravelAuth\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use Laraverse\LaravelAuth\Enums\OtpPurpose;
use Laraverse\LaravelAuth\Exceptions\RegistrationException;
use Laraverse\LaravelAuth\Models\User;

class AuthService
{
    public function __construct(
        protected OtpService $otpService,
        protected RoleAndPermissionService $roleAndPermissionService,
    ) {
    }

    /**
     * @param  array{name: string, email: string, password: string}  $data
     */
    public function register(array $data): Model&Authenticatable
    {
        $user = DB::transaction(function () use ($data) {
            $user = $this->userModel()::query()->create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => $data['password'],
                'email_verified_at' => null,
            ]);

            $assigned = $this->roleAndPermissionService->assignUserRoleWithPermissions(
                $user,
                (string) config('laravel-auth.default_role', 'user')
            );

            if (! $assigned) {
                throw new RegistrationException('Default role not found. Run LaravelAuthSeeder before registering users.');
            }

            DB::afterCommit(function () use ($user): void {
                $this->otpService->send($user->email, OtpPurpose::EMAIL_VERIFICATION);
            });

            return $user;
        });

        return $user;
    }

    /**
     * @param  array{email: string, password: string}  $credentials
     * @return array{user: Model&Authenticatable, token: string}|array{error: true, status: int, message: string}
     */
    public function login(array $credentials): array
    {
        $user = $this->userModel()::query()
            ->withTrashed()
            ->where('email', $credentials['email'])
            ->first();

        if (! $user || ! Hash::check($credentials['password'], $user->getAuthPassword())) {
            return [
                'error' => true,
                'status' => 401,
                'message' => 'Invalid credentials',
            ];
        }

        if (method_exists($user, 'trashed') && $user->trashed()) {
            return [
                'error' => true,
                'status' => 401,
                'message' => 'Invalid credentials',
            ];
        }

        if (! $user->hasVerifiedEmail()) {
            return [
                'error' => true,
                'status' => 403,
                'message' => 'Please verify your email before logging in.',
            ];
        }

        $user->forceFill(['last_login_at' => now()])->save();

        $abilities = config('laravel-auth.token_abilities', ['*']);

        $token = $user->createToken(
            (string) config('laravel-auth.token_name'),
            is_array($abilities) ? $abilities : ['*']
        )->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    public function logout(?string $accessToken): void
    {
        if ($accessToken === null) {
            return;
        }

        PersonalAccessToken::findToken($accessToken)?->delete();
    }

    /**
     * @return array{user?: Model&Authenticatable, error?: true, status?: int, message?: string}
     */
    public function verifyEmail(string $email, string $otp): array
    {
        $user = $this->userModel()::query()->where('email', $email)->first();

        if (! $user) {
            return [
                'error' => true,
                'status' => 422,
                'message' => 'Invalid or expired OTP',
            ];
        }

        if ($user->hasVerifiedEmail()) {
            return [
                'error' => true,
                'status' => 422,
                'message' => 'Email is already verified.',
            ];
        }

        if (! $this->otpService->verify($email, $otp, OtpPurpose::EMAIL_VERIFICATION)) {
            return [
                'error' => true,
                'status' => 422,
                'message' => 'Invalid or expired OTP',
            ];
        }

        $user->markEmailAsVerified();

        return ['user' => $user->fresh()];
    }

    public function resendVerification(string $email): void
    {
        $user = $this->userModel()::query()->where('email', $email)->first();

        if (! $user || $user->hasVerifiedEmail()) {
            return;
        }

        $this->otpService->send($user->email, OtpPurpose::EMAIL_VERIFICATION);
    }

    /**
     * @return class-string<Model&Authenticatable>
     */
    protected function userModel(): string
    {
        return (string) config('laravel-auth.user_model', User::class);
    }
}
