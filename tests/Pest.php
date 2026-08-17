<?php

use Illuminate\Support\Facades\Notification;
use Laraverse\LaravelAuth\Tests\TestCase;

uses(TestCase::class)->in('Feature/AuthApiTest.php');

require __DIR__.'/Pest.session.php';

function authUrl(string $path = ''): string
{
    $prefix = trim((string) config('laravel-auth.route_prefix', 'api/v1/auth'), '/');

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
