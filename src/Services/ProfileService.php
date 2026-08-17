<?php

declare(strict_types=1);

namespace Laraverse\LaravelAuth\Services;

use Illuminate\Contracts\Auth\Authenticatable;
use Laraverse\LaravelAuth\Enums\OtpPurpose;

class ProfileService
{
    public function __construct(
        protected OtpService $otpService,
    ) {
    }

    /**
     * @param  array{name: string, email: string}  $data
     */
    public function update(Authenticatable $user, array $data): Authenticatable
    {
        $emailChanged = strcasecmp((string) $user->email, $data['email']) !== 0;

        $user->fill([
            'name' => $data['name'],
            'email' => $data['email'],
        ]);

        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($emailChanged) {
            $this->otpService->send($user->email, OtpPurpose::EMAIL_VERIFICATION);
        }

        return $user->fresh();
    }

    public function delete(Authenticatable $user): void
    {
        $user->tokens()->delete();

        $user->forceFill([
            'email' => 'deleted_'.$user->getAuthIdentifier().'_'.$user->email,
        ])->save();

        $user->delete();
    }
}
