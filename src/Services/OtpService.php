<?php

declare(strict_types=1);

namespace Laraverse\LaravelAuth\Services;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Laraverse\LaravelAuth\Enums\OtpPurpose;
use Laraverse\LaravelAuth\Models\Otp;
use Laraverse\LaravelAuth\Notifications\EmailVerificationOtpNotification;
use Laraverse\LaravelAuth\Notifications\PasswordResetOtpNotification;

class OtpService
{
    public function send(string $email, OtpPurpose $purpose): void
    {
        $this->invalidateUnused($email, $purpose);

        $length = (int) config('laravel-auth.otp.length', 6);
        $ttlMinutes = (int) config('laravel-auth.otp.ttl_minutes', 10);
        $plainCode = $this->generateNumericCode($length);

        Otp::query()->create([
            'email' => $email,
            'purpose' => $purpose,
            'code' => Hash::make($plainCode),
            'expires_at' => now()->addMinutes($ttlMinutes),
            'attempts' => 0,
        ]);

        $notification = $purpose === OtpPurpose::EMAIL_VERIFICATION
            ? new EmailVerificationOtpNotification($plainCode)
            : new PasswordResetOtpNotification($plainCode);

        Notification::route('mail', $email)->notify($notification);
    }

    public function verify(string $email, string $code, OtpPurpose $purpose): bool
    {
        $otp = Otp::query()
            ->where('email', $email)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->orderByDesc('id')
            ->first();

        if (! $otp) {
            return false;
        }

        $maxAttempts = (int) config('laravel-auth.otp.max_attempts', 5);

        if ($otp->expires_at->isPast() || $otp->attempts >= $maxAttempts) {
            return false;
        }

        if (! Hash::check($code, $otp->code)) {
            $otp->increment('attempts');

            return false;
        }

        $otp->forceFill([
            'consumed_at' => now(),
        ])->save();

        return true;
    }

    public function invalidateUnused(string $email, OtpPurpose $purpose): void
    {
        Otp::query()
            ->where('email', $email)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);
    }

    protected function generateNumericCode(int $length): string
    {
        $max = (10 ** $length) - 1;

        return str_pad((string) random_int(0, $max), $length, '0', STR_PAD_LEFT);
    }
}
