<?php

declare(strict_types=1);

namespace Laraverse\LaravelAuth\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Laraverse\LaravelAuth\Enums\OtpPurpose;
use Laraverse\LaravelAuth\Models\User;

class PasswordService
{
    public function __construct(
        protected OtpService $otpService,
    ) {
    }

    public function forgot(string $email): void
    {
        $user = $this->userModel()::query()->where('email', $email)->first();

        if (! $user) {
            return;
        }

        $this->otpService->send($user->email, OtpPurpose::PASSWORD_RESET);
    }

    /**
     * @param  array{email: string, otp: string, password: string}  $data
     * @return array{user?: Model&Authenticatable, error?: true, status?: int, message?: string}
     */
    public function reset(array $data): array
    {
        $user = $this->userModel()::query()->where('email', $data['email'])->first();

        if (! $user || ! $this->otpService->verify($data['email'], $data['otp'], OtpPurpose::PASSWORD_RESET)) {
            return [
                'error' => true,
                'status' => 422,
                'message' => 'Invalid or expired OTP',
            ];
        }

        $user->forceFill([
            'password' => $data['password'],
        ])->save();

        $user->tokens()->delete();

        return ['user' => $user];
    }

    public function change(Authenticatable $user, string $password): void
    {
        $user->forceFill([
            'password' => $password,
        ])->save();

        if (method_exists($user, 'tokens')) {
            $user->tokens()->delete();
        }
    }

    /**
     * @return class-string<Model&Authenticatable>
     */
    protected function userModel(): string
    {
        return (string) config('laravel-auth.user_model', User::class);
    }
}
