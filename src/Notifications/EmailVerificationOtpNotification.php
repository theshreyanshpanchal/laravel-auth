<?php

declare(strict_types=1);

namespace Laraverse\LaravelAuth\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmailVerificationOtpNotification extends Notification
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
            ->subject('Email verification code')
            ->greeting('Hello!')
            ->line('Use the following code to verify your email address:')
            ->line($this->otp)
            ->line("This code expires in {$minutes} minutes.")
            ->line('If you did not create an account, you can ignore this email.');
    }
}
