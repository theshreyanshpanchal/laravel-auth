<?php

use Illuminate\Support\Facades\Notification;
use Laraverse\LaravelAuth\Tests\TestCase;

uses(TestCase::class)->in('Feature');

function authUrl(string $path = ''): string
{
    $prefix = trim((string) config('laravel-auth.route_prefix', 'api/auth'), '/');

    return '/'.trim($prefix.($path !== '' ? '/'.$path : ''), '/');
}

function extractOnDemandOtp(string $notificationClass): string
{
    $otp = null;

    Notification::assertSentOnDemand($notificationClass, function ($notification) use (&$otp) {
        $otp = $notification->otp;

        return true;
    });

    return (string) $otp;
}
