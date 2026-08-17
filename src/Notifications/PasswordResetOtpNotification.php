<?php

declare(strict_types=1);

namespace Laraverse\LaravelAuth\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordResetOtpNotification extends Notification
{
    public function __construct(public readonly string $otp)
    {
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $minutes = (int) config('laravel-auth.otp.ttl_minutes', 10);

        return (new MailMessage)
            ->subject('Password reset code')
            ->greeting('Hello!')
            ->line('Use the following code to reset your password:')
            ->line($this->otp)
            ->line("This code expires in {$minutes} minutes.")
            ->line('If you did not request a password reset, you can ignore this email.');
    }
}
